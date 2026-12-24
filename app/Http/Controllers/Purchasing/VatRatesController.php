<?php

namespace App\Http\Controllers\Purchasing;

use App\Enums\VatCode;
use App\Http\Controllers\Controller;
use App\Models\VatRate;
use App\Support\Decimal;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** MWST-Sätze: Ein neuer Satz beendet den bisherigen am Tag davor, so bleibt die Reihe ohne Lücke. */
class VatRatesController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('einkauf/mwst', [
            'rates' => VatRate::query()->orderByDesc('code')->orderByDesc('valid_from')->get()->map(fn (VatRate $rate): array => [
                'id' => $rate->id,
                'label' => $rate->code->label(),
                'rate_basis_points' => $rate->rate_basis_points,
                'valid_from' => $rate->valid_from,
                'valid_until' => $rate->valid_until,
                'lock_version' => $rate->lock_version,
            ])->all(),
            'codes' => $this->choices(VatCode::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['bail', 'required', Rule::enum(VatCode::class)],
            'rate' => $this->rateRule(),
            'valid_from' => ['bail', 'required', 'date_format:Y-m-d', function (string $attribute, mixed $value, Closure $fail) use ($request): void {
                $latest = VatRate::query()->where('code', $request->string('code')->toString())->max('valid_from');
                if ($latest !== null && $value <= $latest) {
                    $fail('Bitte ein Datum nach dem '.CarbonImmutable::parse($latest)->format('d.m.Y').' wählen; seither gilt der bisherige Satz.');
                }
            }],
        ], [], self::LABELS);

        DB::transaction(function () use ($data): void {
            VatRate::query()->where('code', $data['code'])->whereNull('valid_until')->first()
                ?->update(['valid_until' => CarbonImmutable::parse($data['valid_from'])->subDay()->toDateString()]);
            VatRate::query()->create(['code' => $data['code'], 'valid_from' => $data['valid_from'], 'rate_basis_points' => Decimal::toHundredths($data['rate'])]);
        });

        return redirect()->route('purchasing.mwst')->with('status', 'MWST-Satz angelegt.');
    }

    /** Nur die Prozente lassen sich berichtigen, die Gültigkeit folgt aus der Reihe. */
    public function update(Request $request, string $id): RedirectResponse
    {
        $rate = VatRate::query()->findOrFail($id);
        $rate->assertLockVersion($request->input('lock_version'));
        $data = $request->validate(['rate' => $this->rateRule()], [], self::LABELS);
        $rate->update(['rate_basis_points' => Decimal::toHundredths($data['rate'])]);

        return redirect()->route('purchasing.mwst')->with('status', 'MWST-Satz gespeichert.');
    }

    private const array LABELS = ['code' => 'Art', 'rate' => 'Satz in Prozent', 'valid_from' => 'Gültig ab'];

    /** @return list<mixed> */
    private function rateRule(): array
    {
        return ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
            $points = Decimal::toHundredths((string) $value);
            if ($points === null || $points > 10000) {
                $fail('Bitte einen Satz in Prozent eingeben, zum Beispiel 8.1.');
            }
        }];
    }
}

<?php

namespace App\Http\Controllers\Budget;

use App\Enums\UnitType;
use App\Http\Controllers\Controller;
use App\Models\OrganizationUnit;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Schulhäuser, Fachschaften und Klassen. Die Art steht nach dem Anlegen fest, weil Budgets daran hängen. */
class OrganizationUnitsController extends Controller
{
    private const array LABELS = ['unit_type' => 'Art', 'name' => 'Name', 'school_year' => 'Schuljahr'];

    public function index(): Response
    {
        $order = array_flip(array_column(UnitType::cases(), 'value'));

        return Inertia::render('budgets/einheiten', [
            'units' => OrganizationUnit::query()->orderByDesc('school_year')->orderBy('name')->get()
                ->sortBy(fn (OrganizationUnit $unit): int => $order[$unit->unit_type->value])
                ->map(fn (OrganizationUnit $unit): array => [
                    'id' => $unit->id,
                    'unit_type' => $unit->unit_type->value,
                    'type' => $unit->unit_type->label(),
                    'name' => $unit->name,
                    'school_year' => $unit->school_year,
                    'lock_version' => $unit->lock_version,
                ])->values()->all(),
            'types' => $this->choices(UnitType::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $type = $request->validate(['unit_type' => ['required', Rule::enum(UnitType::class)]], [], self::LABELS)['unit_type'];
        OrganizationUnit::query()->create(['unit_type' => $type, ...$this->data($request, UnitType::from($type))]);

        return redirect()->route('budgets.units')->with('status', 'Eintrag angelegt.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $unit = OrganizationUnit::query()->findOrFail($id);
        $unit->assertLockVersion($request->input('lock_version'));
        $unit->update($this->data($request, $unit->unit_type, $id));

        return redirect()->route('budgets.units')->with('status', 'Eintrag gespeichert.');
    }

    /** @return array{name: string, school_year: string|null} */
    private function data(Request $request, UnitType $type, ?string $id = null): array
    {
        $year = $type === UnitType::SchoolClass ? $request->validate(['school_year' => ['bail', 'required', 'string', $this->schoolYear(...)]], [], self::LABELS)['school_year'] : null;
        $name = $request->validate(['name' => ['required', 'string', 'max:120', function (string $attribute, mixed $value, Closure $fail) use ($type, $year, $id): void {
            $taken = OrganizationUnit::query()->where('unit_type', $type)->where('school_year', $year)->whereLike('name', addcslashes((string) $value, '\\%_'));
            if ($taken->when($id, fn ($q) => $q->whereKeyNot($id))->exists()) {
                $fail('Diesen Namen gibt es schon.');
            }
        }]], [], self::LABELS)['name'];

        return ['name' => $name, 'school_year' => $year];
    }

    private function schoolYear(string $attribute, mixed $value, Closure $fail): void
    {
        if (preg_match('#^(20\d\d)/(\d\d)$#', (string) $value, $match) !== 1 || ((int) $match[1] + 1) % 100 !== (int) $match[2]) {
            $fail('Bitte das Schuljahr so eingeben: 2026/27.');
        }
    }
}

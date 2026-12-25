<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalLevel;
use App\Enums\ProductType;
use App\Enums\UnitType;
use App\Enums\VatCode;
use App\Models\OrderItem;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\User;
use App\Support\CurrentUser;
use App\Support\LocalDate;
use Closure;
use EduKSX\Core\Http\ETag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    protected function me(): User
    {
        return CurrentUser::require();
    }

    /** Antwort mit Personendaten oder Geheimnissen: nie zwischenspeichern. */
    protected function json(mixed $data): JsonResponse
    {
        return new JsonResponse($data, 200, ETag::privateHeaders(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Gelieferte Stück je bestellter Position und das Datum; leere Felder und 0 fallen weg.
     *
     * @return array{array<string, int>, string}
     */
    protected function delivery(Request $request): array
    {
        $data = $request->validate([
            'quantities' => ['required', 'array', 'max:500'],
            'quantities.*' => ['nullable', 'integer', 'between:0,'.OrderItem::MAX_QUANTITY],
            'received_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.LocalDate::today()],
        ], ['received_on.before_or_equal' => 'Das Datum liegt in der Zukunft.'], ['quantities' => 'Menge', 'quantities.*' => 'Menge', 'received_on' => 'Geliefert am']);
        $quantities = array_filter(array_map(intval(...), $data['quantities']));
        if ($quantities === []) {
            throw ValidationException::withMessages(['quantities' => 'Bitte bei mindestens einer Position eine Menge eintragen.']);
        }
        abort_unless(array_all(array_keys($quantities), fn (int|string $id): bool => str((string) $id)->isUuid()), 404);

        return [array_change_key_case($quantities), $data['received_on']];
    }

    /** Antwort des Geräts, unverändert als JSON für Auth\Passkeys. */
    protected function credential(Request $request): string
    {
        $request->validate(['credential' => ['required', 'array']]);

        return json_encode($request->input('credential'), JSON_THROW_ON_ERROR);
    }

    /**
     * Auswahlliste für die Oberfläche.
     *
     * @param  list<ProductType|VatCode|UnitType|ApprovalLevel>  $cases
     * @return list<array{value: string, label: string}>
     */
    protected function choices(array $cases): array
    {
        return array_map(fn (ProductType|VatCode|UnitType|ApprovalLevel $case): array => ['value' => $case->value, 'label' => $case->label()], $cases);
    }

    /**
     * Name ohne Rücksicht auf Gross- und Kleinschreibung einmal je Schule, wie im Import.
     *
     * @param  class-string<Supplier|ProductCategory>  $model
     */
    protected function uniqueName(string $model, ?string $id): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($model, $id): void {
            $taken = $model::query()->when($id, fn (Builder $q): Builder => $q->whereKeyNot($id))->whereLike('name', addcslashes((string) $value, '\\%_'))->exists();
            if ($taken) {
                $fail('Diesen Namen gibt es schon.');
            }
        };
    }
}

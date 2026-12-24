<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalLevel;
use App\Enums\ProductType;
use App\Enums\UnitType;
use App\Enums\VatCode;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\User;
use App\Support\CurrentUser;
use Closure;
use EduKSX\Core\Http\ETag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

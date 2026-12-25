<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Closure;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

/** Gemeinsames aller Wege der API: Listen mit Cursor, unbekannte Felder und Parameter (API-Standard A2, A5). */
abstract class ApiController extends Controller
{
    /**
     * Eine Seite der Liste; Filter prüft vorher {@see self::filters()}.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $sortable
     * @param  Closure(TModel): array<string, mixed>  $map
     */
    protected function page(Request $request, Builder $query, array $sortable, string $defaultSort, Closure $map): JsonResponse
    {
        try {
            return new JsonResponse(CursorPagination::paginate($query, $request, $sortable, $defaultSort, $map));
        } catch (QueryException|UnexpectedValueException $e) {
            // ein selbst gebauter Cursor mit falschen Werten
            throw $request->filled('cursor') ? ProblemException::common(422, 'invalid_cursor', 'Der Cursor ist ungültig.') : $e;
        }
    }

    /**
     * Filter einer Liste; alles ausser ihnen und den Parametern zum Blättern wird abgelehnt.
     *
     * @param  array<string, list<mixed>>  $rules
     * @return array<string, mixed>
     */
    protected function filters(Request $request, array $rules = []): array
    {
        $this->rejectUnknown(array_keys($request->query()), ['cursor', 'limit', 'sort', ...array_keys($rules)]);

        return $rules === [] ? [] : validator($request->query(), $rules)->validate();
    }

    /**
     * Unbekannte Felder und Parameter ablehnen statt übergehen.
     *
     * @param  list<int|string>  $given
     * @param  list<string>  $known
     */
    protected function rejectUnknown(array $given, array $known, string $prefix = ''): void
    {
        $unknown = array_diff(array_map(strval(...), $given), $known);
        if ($unknown !== []) {
            throw ValidationException::withMessages(array_fill_keys(array_map(fn (string $field): string => $prefix.$field, $unknown), 'Dieses Feld gibt es nicht.'));
        }
    }
}

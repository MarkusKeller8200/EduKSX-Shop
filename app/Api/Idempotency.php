<?php

namespace App\Api;

use App\Models\IdempotencyKey;
use App\Models\Order;
use App\Models\User;
use Closure;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Wiederholte Anfragen legen nichts doppelt an (API-Standard B3). Schlüssel, Bestellung und Antwort entstehen in
 * derselben Transaktion: Scheitert die Anfrage, ist der Schlüssel wieder frei.
 */
final class Idempotency
{
    public const string HEADER = 'Idempotency-Key';

    public const int HOURS = 24;

    /**
     * @param  Closure(): Order  $create
     * @param  Closure(Order): array<string, mixed>  $present
     */
    public static function run(Request $request, User $user, Closure $create, Closure $present): JsonResponse
    {
        $key = strtolower(trim((string) $request->headers->get(self::HEADER)));
        if (! str($key)->isUuid()) {
            throw new ProblemException(400, 'idempotency_key_required', 'Die Kopfzeile Idempotency-Key mit einer UUID fehlt oder ist ungültig.');
        }
        $operation = "{$request->method()} /{$request->route()?->uri()}";

        return DB::transaction(function () use ($request, $user, $create, $present, $key, $operation): JsonResponse {
            // läuft die erste Anfrage noch, hält sie die Sperre bis zum Ende ihrer Transaktion
            if (! DB::scalar('select pg_try_advisory_xact_lock(hashtextextended(?, 0))', [self::lockName($user, $operation, $key)])) {
                throw new ProblemException(409, 'idempotency_key_in_use', 'Eine Anfrage mit diesem Idempotency-Key läuft noch.', ['Retry-After' => '1']);
            }
            $fingerprint = self::fingerprint($request);
            $known = IdempotencyKey::query()->where(['user_id' => $user->id, 'operation' => $operation, 'key' => $key])->first();
            if ($known !== null && $known->created_at->lte(now()->subHours(self::HOURS))) {
                $known->delete();
                $known = null;
            }
            if ($known !== null) {
                if (! hash_equals($known->fingerprint, $fingerprint)) {
                    throw new ProblemException(422, 'idempotency_key_reused', 'Dieser Idempotency-Key gehört zu einer Anfrage mit anderem Inhalt.');
                }

                return self::created($request, $known->order_id, $known->response ?? $present($known->order), ['Idempotent-Replayed' => 'true']);
            }
            $order = $create();
            $response = $present($order);
            IdempotencyKey::query()->create(['user_id' => $user->id, 'operation' => $operation, 'key' => $key, 'fingerprint' => $fingerprint, 'order_id' => $order->id, 'response' => $response]);

            return self::created($request, $order->id, $response);
        });
    }

    /** Gespeicherte Antworten zu einer Bestellung leeren, deren Freitext jemand entfernt hat. */
    public static function forgetResponses(Order $order): void
    {
        IdempotencyKey::query()->where('order_id', $order->id)->get()->each(fn (IdempotencyKey $key): bool => $key->update(['response' => null]));
    }

    public static function lockName(User $user, string $operation, string $key): string
    {
        return implode('|', ['idempotency', $user->organization_id, $user->id, $operation, $key]);
    }

    /**
     * @param  array<string, mixed>  $response
     * @param  array<string, string>  $headers
     */
    private static function created(Request $request, string $id, array $response, array $headers = []): JsonResponse
    {
        return new JsonResponse($response, 201, ['Location' => "/{$request->path()}/{$id}", ...$headers], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Prüfwert über Methode, Pfad und Inhalt, unabhängig von der Reihenfolge der Felder; mit Schlüssel, damit sich ein vermuteter Text nicht daran prüfen lässt. */
    private static function fingerprint(Request $request): string
    {
        return hash_hmac('sha256', "{$request->method()} {$request->path()} ".json_encode(self::sorted($request->json()->all()), JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    private static function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return array_map(self::sorted(...), $value);
    }
}

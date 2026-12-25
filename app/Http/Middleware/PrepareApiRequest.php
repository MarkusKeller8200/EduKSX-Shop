<?php

namespace App\Http\Middleware;

use Closure;
use EduKSX\Core\Http\Problem;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\Request;
use JsonException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rahmen jeder Anfrage an die API (API-Standard A6, A7, B5, C5). Die API teilt die Sitzung der Oberfläche: Änderungen
 * kommen deshalb nur als JSON und nie von einer fremden Seite. Ein Browser schickt JSON an fremde Adressen nur mit
 * Freigabe über CORS, und die gibt es nur fürs Lesen ohne Anmeldung.
 */
final class PrepareApiRequest
{
    private const int MAX_BYTES = 1_000_000;

    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');
        try {
            // auch lesend: Ein Link auf einer fremden Seite soll keine Auskunft auslösen
            if (in_array($request->headers->get('Sec-Fetch-Site'), ['cross-site', 'same-site'], true)) {
                throw ProblemException::common(403, 'forbidden', 'Die Anfrage kommt von einer fremden Seite.');
            }
            if (! $request->isMethodSafe()) {
                $this->check($request);
            }
            $response = $next($request);
        } catch (ProblemException $e) {
            $response = Problem::fromThrowable($e, $request);
        }
        if ($response->getStatusCode() === 401 && $response->headers->get('Content-Type') !== 'application/problem+json') {
            // eine abgelaufene Sitzung meldet eduksx/core sonst als einfaches JSON
            $response = Problem::response($request, 401);
        }
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    private function check(Request $request): void
    {
        $origin = $request->headers->get('Origin');
        if ($origin !== null && $origin !== $request->getSchemeAndHttpHost()) {
            throw ProblemException::common(403, 'forbidden', 'Die Anfrage kommt von einer fremden Seite.');
        }
        if ($request->getContentTypeFormat() !== 'json') {
            throw ProblemException::common(415, 'unsupported_media_type', 'Bitte JSON mit Content-Type application/json senden.');
        }
        $content = $request->getContent();
        if (strlen($content) > self::MAX_BYTES) {
            throw ProblemException::common(413, 'payload_too_large', 'Höchstens 1 MB.');
        }
        try {
            $data = json_decode($content, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $data = null;
        }
        // PostgreSQL speichert das Zeichen NUL nicht
        if (! is_array($data) || str_contains((string) json_encode($data), '\u0000')) {
            throw ProblemException::common(400, 'bad_request', 'Der Inhalt ist kein lesbares JSON-Objekt.');
        }
    }
}

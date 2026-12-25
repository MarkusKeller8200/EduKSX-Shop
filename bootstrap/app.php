<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PrepareApiRequest;
use App\Http\Middleware\SetOrganization;
use App\Http\Pages\ErrorPage;
use EduKSX\Core\Auth\PasskeyFailed;
use EduKSX\Core\Eloquent\StaleModel;
use EduKSX\Core\Http\Middleware\SessionTimeout;
use EduKSX\Core\Http\Problem;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // hinter einem Reverse Proxy: nur HTTPS und Client-IP aus den Proxy-Kopfzeilen, nie Host oder Port; Schutz-Kopfzeilen setzt eduksx/core
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        $middleware->web(append: [
            SessionTimeout::class,
            SetOrganization::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
        // die API teilt die Sitzung der Oberfläche, bis die Anmeldung über EduKSX-Ident steht
        $middleware->api(prepend: [
            PrepareApiRequest::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            SessionTimeout::class,
            SetOrganization::class,
        ]);
        // Mandant und Fehlerseiten stehen bereit, bevor Anmeldung, Rechte und Modelle geprüft werden
        $middleware->appendToPriorityList(StartSession::class, SessionTimeout::class);
        $middleware->appendToPriorityList(SessionTimeout::class, SetOrganization::class);
        $middleware->appendToPriorityList(SetOrganization::class, HandleInertiaRequests::class);

        $middleware->redirectGuestsTo('/anmelden');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['code', 'proof', 'credential', 'current_password', 'password', 'password_confirmation']);
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*') || $request->expectsJson());
        // Der genaue Grund steht nur im Sicherheitsprotokoll (PK6)
        $exceptions->dontReport(PasskeyFailed::class);
        $exceptions->render(function (PasskeyFailed $e, Request $request): JsonResponse|RedirectResponse {
            $message = match ($e->reason) {
                'no_challenge' => 'Das hat zu lange gedauert. Bitte nochmals versuchen.',
                'already_registered' => 'Dieser Passkey ist schon eingerichtet.',
                'label' => 'Bitte eine kurze Bezeichnung mit höchstens 40 Zeichen eingeben.',
                'last_factor' => 'Der letzte Passkey lässt sich nicht entfernen. Richten Sie zuerst einen weiteren ein.',
                default => 'Das hat mit dem Passkey nicht geklappt. Bitte nochmals versuchen.',
            };

            return $request->header('X-Inertia') ? back()->withErrors(['passkey' => $message]) : new JsonResponse(['message' => $message], 422, ['Cache-Control' => 'no-store']);
        });
        Problem::register($exceptions);
        // Fehler der aufrufenden Seite gehören nicht ins Protokoll: Ihr Text kann Eingaben enthalten
        $exceptions->dontReportWhen(fn (Throwable $e): bool => $e instanceof ProblemException && $e->status < 500);
        $exceptions->dontReport(StaleModel::class);
        $exceptions->render(fn (StaleModel $e, Request $request): RedirectResponse => back()->withErrors(['lock_version' => 'Jemand anderes hat diesen Eintrag inzwischen geändert. Bitte schliessen, nochmals öffnen und erneut ändern.']));
        $exceptions->respond(ErrorPage::respond(...));
    })->create();

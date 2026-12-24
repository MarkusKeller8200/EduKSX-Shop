<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\User;
use App\Support\CurrentUser;
use App\Support\Footer;
use Closure;
use EduKSX\Core\Access\Abilities;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** Seiten mit Anmeldung nie zwischenspeichern, damit «Zurück» nach dem Abmelden nichts zeigt. */
    public function handle(Request $request, Closure $next): Response
    {
        $isSignedIn = CurrentUser::get() !== null;
        $response = parent::handle($request, $next);
        if ($isSignedIn) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = CurrentUser::get();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'user' => $user === null ? null : fn (): array => $this->user($user),
            'footer' => fn (): array => Footer::props(),
            'status' => fn () => $request->hasSession() ? $request->session()->get('status') : null,
        ];
    }

    /** @return array{name: string, role: string, organization: string, can: array<string, bool>} */
    private function user(User $user): array
    {
        return [
            'name' => $user->name,
            'role' => $user->role->label(),
            'organization' => (string) Organization::query()->whereKey($user->organization_id)->value('name'),
            // Rechte nur für die Anzeige; geprüft wird immer auf dem Server
            'can' => collect(array_keys(Abilities::all()))->mapWithKeys(fn (string $ability): array => [$ability => $user->can($ability)])->all(),
        ];
    }
}

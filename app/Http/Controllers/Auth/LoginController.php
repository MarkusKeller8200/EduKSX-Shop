<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Data\Actor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/** Anmeldung nur mit Passkey und Benutzerverifikation, ohne Kontoangabe (KONZEPT-ANMELDUNG PK1, PK6, PP2). */
class LoginController extends Controller
{
    public function create(): Response
    {
        Inertia::clearHistory();

        return Inertia::render('auth/anmelden');
    }

    public function options(Request $request): JsonResponse
    {
        return $this->json(Passkeys::loginOptions($request));
    }

    public function store(Request $request): JsonResponse
    {
        $user = null;
        Passkeys::login($request, $this->credential($request), function (string $id) use (&$user): bool {
            // Der Mandant folgt erst aus dem Konto
            $user = User::query()->withoutGlobalScope('organization')->find($id);

            return $user instanceof User && $user->isActive();
        });
        abort_unless($user instanceof User, 401);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_on' => now()->toDateString()])->saveQuietly();

        return $this->json(['redirect' => $request->session()->pull('url.intended', route('start'))]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $this->me();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();
        LocalLogin::log('session.logout', $user->organization_id, new Actor('user', $user->id));

        return redirect()->route('login')->with('status', 'Sie sind abgemeldet.');
    }
}

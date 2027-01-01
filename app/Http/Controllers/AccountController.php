<?php

namespace App\Http\Controllers;

use App\Auth\AccountSetups;
use App\Data\PersonalExport;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Data\Actor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Eigenes Konto: Passkeys, Wiederherstellungscodes und Passwort; Ändern nur mit frischer Bestätigung. */
class AccountController extends Controller
{
    public function show(): Response
    {
        $user = $this->me();

        return Inertia::render('konto', [
            'account' => ['name' => $user->name, 'email' => $user->email, 'role' => $user->role->label()],
            'passkeys' => Passkeys::forOwner($user->id),
            'codes' => count($user->recovery_codes ?? []),
            'minimum' => PasswordRules::MIN_WITHOUT_SECOND_FACTOR,
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        $user = $this->me();

        return $this->json(Passkeys::registrationOptions($request, $user->id, $user->email));
    }

    public function store(Request $request): JsonResponse
    {
        $label = $request->validate(['label' => ['required', 'string', 'max:'.Passkeys::LABEL_MAX]])['label'];
        Passkeys::register($request, $this->me()->id, $this->credential($request), $label);

        return $this->json(['redirect' => route('account')]);
    }

    public function destroy(Request $request, string $passkey): RedirectResponse
    {
        $user = $this->me();
        // Unter der Passkey-Pflicht bleibt immer mindestens ein Passkey (PK7)
        Passkeys::remove($user->id, $passkey, secondFactorRequired: true);
        // Auf einem verlorenen Gerät kann noch eine Sitzung offen sein
        AccountSetups::endSessions($user, $request->session()->getId());

        return redirect()->route('account')->with('status', 'Passkey entfernt. Andere Sitzungen sind abgemeldet.');
    }

    public function codes(): JsonResponse
    {
        $user = $this->me();
        $codes = AccountSetups::renewCodes($user);
        LocalLogin::log('mfa.codes_renewed', $user->organization_id, new Actor('user', $user->id));

        return $this->json(['codes' => $codes]);
    }

    /** «Meine Daten» (DB B8): vor der Ausgabe im Sicherheitsprotokoll, auf dem Server bleibt nichts liegen. */
    public function export(): JsonResponse
    {
        $user = $this->me();
        $purpose = PersonalExport::selfAccess();
        LocalLogin::log('export.personal_data', $user->organization_id, new Actor('user', $user->id), ['user_id' => $user->id, ...$purpose->details()]);

        return $this->json(PersonalExport::forSelf($user, $purpose));
    }

    public function password(Request $request): RedirectResponse
    {
        $user = $this->me();
        $data = $request->validate(['password' => ['required', 'string', 'confirmed', PasswordRules::rule()]]);
        $user->update(['password' => $data['password']]);
        AccountSetups::endSessions($user, $request->session()->getId());
        LocalLogin::log('password.reset', $user->organization_id, new Actor('user', $user->id));

        return redirect()->route('account')->with('status', 'Passwort geändert. Andere Sitzungen sind abgemeldet.');
    }
}

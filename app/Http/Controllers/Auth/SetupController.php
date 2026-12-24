<?php

namespace App\Http\Controllers\Auth;

use App\Auth\AccountSetups;
use App\Enums\SetupPurpose;
use App\Http\Controllers\Controller;
use App\Models\User;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\PasswordRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Passkey über den Einrichtungslink einrichten: Nachweis bzw. Passwort, dann Passkey und Wiederherstellungscodes. */
class SetupController extends Controller
{
    public function open(Request $request, string $token): RedirectResponse
    {
        abort_unless(AccountSetups::open($request, $token), 403);

        return redirect()->route('setup');
    }

    public function show(Request $request): Response
    {
        ['setup' => $setup, 'user' => $user, 'proven' => $isProven, 'password' => $hasPassword] = AccountSetups::current($request);

        return Inertia::render('auth/einrichten', [
            'account' => $user->email,
            'step' => match (true) {
                ! $isProven => $setup->purpose === SetupPurpose::Recovery ? 'recovery_code' : 'proof',
                ! $hasPassword => 'password',
                default => 'passkey',
            },
            'minimum' => PasswordRules::MIN_WITHOUT_SECOND_FACTOR,
        ]);
    }

    public function prove(Request $request): RedirectResponse
    {
        $data = $request->validate(['proof' => ['required', 'string', 'max:'.PasswordRules::MAX]]);
        if (! AccountSetups::prove($request, $data['proof'])) {
            throw ValidationException::withMessages(['proof' => 'Diese Angabe stimmt nicht.']);
        }

        return redirect()->route('setup');
    }

    public function password(Request $request): RedirectResponse
    {
        abort_unless(AccountSetups::current($request)['setup']->purpose === SetupPurpose::Activation, 403);
        $data = $request->validate(['password' => ['required', 'string', 'confirmed', PasswordRules::rule()]]);
        AccountSetups::setPassword($request, $data['password']);

        return redirect()->route('setup');
    }

    public function options(Request $request): JsonResponse
    {
        $user = $this->ready($request);

        return $this->json(Passkeys::registrationOptions($request, $user->id, $user->email));
    }

    public function store(Request $request): JsonResponse
    {
        $this->ready($request);
        $label = $request->validate(['label' => ['required', 'string', 'max:'.Passkeys::LABEL_MAX]])['label'];

        return $this->json(['codes' => AccountSetups::complete($request, $this->credential($request), $label)]);
    }

    private function ready(Request $request): User
    {
        $current = AccountSetups::current($request);
        abort_unless($current['proven'] && $current['password'], 403);

        return $current['user'];
    }
}

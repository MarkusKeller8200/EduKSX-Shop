<?php

namespace App\Auth;

use App\Enums\SetupPurpose;
use App\Models\AccountSetup;
use App\Models\User;
use App\Support\CurrentUser;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\RecoveryCodes;
use EduKSX\Core\Data\Actor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Passkey einrichten über einen einmaligen Link (KONZEPT-ANMELDUNG RG4, PP3, PP6, PP11). Ein neues Konto braucht nur den
 * Link und setzt dabei ein Passwort als Rückfall. Danach braucht es immer zwei Dinge: den Link und dazu einen
 * Wiederherstellungscode (recovery) bzw. das Passwort oder den übergebenen Code (reset). Der Link meldet nie an.
 */
final class AccountSetups
{
    /** Sitzung: geöffneter Link (Kennung) und erledigte Schritte. */
    private const SESSION = 'shop.setup';

    private const PROOF_DECAY_SECONDS = 900;

    /**
     * Neuer Link; ein früherer ist damit ungültig. Link und Code gibt es nur dieses eine Mal im Klartext.
     *
     * @return array{link: string, code: string|null}
     */
    public static function issue(User $user, SetupPurpose $purpose): array
    {
        $token = Str::random(48);
        $code = $purpose === SetupPurpose::Reset ? RecoveryCodes::generate(1) : null;
        DB::transaction(function () use ($user, $purpose, $token, $code): void {
            self::query()->where('user_id', $user->id)->delete();
            if ($purpose === SetupPurpose::Reset) {
                Passkeys::forgetAccount($user->id);
                $user->forceFill(['recovery_codes' => null])->save();
                self::endSessions($user);
                self::log('mfa.reset', $user);
            }
            AccountSetup::query()->create([
                'organization_id' => $user->organization_id,
                'user_id' => $user->id,
                'purpose' => $purpose,
                'token_hash' => self::hash($token),
                'code_hash' => $code['hashes'][0] ?? null,
                'expires_at' => $purpose === SetupPurpose::Activation
                    ? now()->addHours((int) config('shop.accounts.activation_hours'))
                    : now()->addMinutes((int) config('shop.accounts.recovery_minutes')),
            ]);
            self::log('account.setup_link', $user, ['purpose' => $purpose->value]);
        });

        return ['link' => route('setup.open', ['token' => $token]), 'code' => $code['plain'][0] ?? null];
    }

    /** Link öffnen: Kennung in die Sitzung, damit der Schlüssel nicht in der Adresszeile stehen bleibt. */
    public static function open(Request $request, string $token): bool
    {
        $setup = self::query()->where('token_hash', self::hash($token))->first();
        if ($setup === null || self::account($setup) === null) {
            return false;
        }
        $request->session()->invalidate();
        $request->session()->put(self::SESSION, ['id' => $setup->id, 'proven' => $setup->purpose === SetupPurpose::Activation, 'password' => $setup->purpose !== SetupPurpose::Activation]);

        return true;
    }

    /** @return array{setup: AccountSetup, user: User, proven: bool, password: bool} */
    public static function current(Request $request): array
    {
        /** @var array{id: string, proven: bool, password: bool}|null $state */
        $state = $request->session()->get(self::SESSION);
        $setup = $state === null ? null : self::query()->find($state['id']);
        $user = $setup === null ? null : self::account($setup);
        abort_if($state === null || $setup === null || $user === null, 403);

        // Aktivierung unterbrochen oder zweimal geöffnet: Sobald ein Passwort besteht, genügt der Link allein nicht mehr (PP6)
        if (! $state['password'] && $user->password !== null) {
            $state = ['proven' => false, 'password' => true];
        }

        return ['setup' => $setup, 'user' => $user, 'proven' => $state['proven'], 'password' => $state['password']];
    }

    /** Zweiter Nachweis neben dem Link; ein Wiederherstellungscode ist damit verbraucht. */
    public static function prove(Request $request, string $proof): bool
    {
        ['setup' => $setup, 'user' => $user] = self::current($request);
        $key = 'shop-setup:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, (int) config('shop.accounts.proof_attempts'))) {
            self::log('login.locked', $user, ['step' => 'setup']);
            abort(429);
        }
        if (! self::isProof($setup, $user, $proof)) {
            RateLimiter::hit($key, self::PROOF_DECAY_SECONDS);
            self::log('login.failed', $user, ['step' => 'setup']);

            return false;
        }
        RateLimiter::clear($key);
        $request->session()->put([self::SESSION.'.proven' => true, self::SESSION.'.password' => true]);

        return true;
    }

    public static function setPassword(Request $request, string $password): void
    {
        $id = self::current($request)['user']->id;
        DB::transaction(function () use ($id, $password): void {
            // zwei gleichzeitige Anfragen: Nur die erste darf das Passwort setzen
            $user = User::query()->withoutGlobalScope('organization')->lockForUpdate()->findOrFail($id);
            abort_if($user->password !== null, 403);
            $user->update(['password' => $password]);
            self::log('password.reset', $user);
        });
        $request->session()->put(self::SESSION.'.password', true);
    }

    /**
     * Passkey speichern und abschliessen: Link verbraucht, alle Sitzungen beendet, neue Wiederherstellungscodes.
     *
     * @return list<string> Codes im Klartext, nur dieses eine Mal
     */
    public static function complete(Request $request, string $credential, string $label): array
    {
        ['setup' => $setup, 'user' => $user] = self::current($request);
        $codes = DB::transaction(function () use ($request, $setup, $user, $credential, $label): array {
            Passkeys::register($request, $user->id, $credential, $label);
            // zwei gleichzeitige Anfragen: Nur die erste löscht die Zeile und darf einrichten
            abort_if(self::query()->whereKey($setup->id)->delete() !== 1, 403);
            self::endSessions($user);

            return self::renewCodes($user);
        });
        $request->session()->forget(self::SESSION);

        return $codes;
    }

    /** @return list<string> */
    public static function renewCodes(User $user): array
    {
        ['plain' => $plain, 'hashes' => $hashes] = RecoveryCodes::generate();
        $user->update(['recovery_codes' => $hashes]);

        return $plain;
    }

    public static function endSessions(User $user, ?string $except = null): void
    {
        DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)
            ->when($except !== null, fn ($query) => $query->where('id', '<>', $except))->delete();
    }

    /** Offenen Link zurückziehen, damit er nach dem Freigeben eines gesperrten Kontos nicht wieder gilt. */
    public static function revoke(User $user): void
    {
        self::query()->where('user_id', $user->id)->delete();
    }

    /** Abgelaufene Links löschen (stündlich). */
    public static function prune(): int
    {
        return (int) self::query()->where('expires_at', '<=', now())->delete();
    }

    private static function isProof(AccountSetup $setup, User $user, string $proof): bool
    {
        if ($setup->purpose === SetupPurpose::Recovery) {
            $remaining = RecoveryCodes::use($proof, $user->recovery_codes ?? []);
            if ($remaining === null) {
                return false;
            }
            $user->update(['recovery_codes' => $remaining]);
            self::log('mfa.recovery_used', $user, ['remaining' => count($remaining)]);

            return true;
        }

        return ($setup->code_hash !== null && RecoveryCodes::use($proof, [$setup->code_hash]) !== null)
            || ($user->password !== null && Hash::check($proof, $user->password));
    }

    /** Konto des Links, solange Link und Konto gültig sind. */
    private static function account(AccountSetup $setup): ?User
    {
        $user = $setup->expires_at->isFuture() ? User::query()->withoutGlobalScope('organization')->find($setup->user_id) : null;

        return $user?->isActive() ? $user : null;
    }

    /**
     * Vor der Anmeldung steht der Mandant noch nicht fest; gesucht wird nur über Kennung oder Schlüssel des Links.
     *
     * @return Builder<AccountSetup>
     */
    private static function query(): Builder
    {
        return AccountSetup::query()->withoutGlobalScope('organization');
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** @param  array<string, mixed>  $details */
    private static function log(string $action, User $user, array $details = []): void
    {
        LocalLogin::log($action, $user->organization_id, CurrentUser::actor() ?? new Actor('user', $user->id), ['user_id' => $user->id] + $details);
    }
}

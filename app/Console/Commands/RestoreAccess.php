<?php

namespace App\Console\Commands;

use App\Auth\AccountSetups;
use App\Enums\SetupPurpose;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Zugang nach Verlust des Passkeys (KONZEPT-ANMELDUNG PP3, PP6): immer Link und ein zweiter Nachweis. */
class RestoreAccess extends Command
{
    protected $signature = 'shop:zugang-wiederherstellen {email : E-Mail des Kontos} {--zuruecksetzen : auch ohne Wiederherstellungscode; entfernt alle Passkeys und Codes und beendet alle Sitzungen}';

    protected $description = 'Einmaligen Link ausgeben, um einen neuen Passkey einzurichten';

    public function handle(): int
    {
        $user = User::query()->where('email', Str::lower(trim((string) $this->argument('email'))))->first();
        if ($user === null || ! $user->isActive() || $user->password === null) {
            $this->components->error('Kein aktives, schon eingerichtetes Konto mit dieser E-Mail. Neue Konten: shop:konto-anlegen.');

            return self::FAILURE;
        }
        $isReset = (bool) $this->option('zuruecksetzen');
        if (! $isReset && ($user->recovery_codes ?? []) === []) {
            $this->components->error('Dieses Konto hat keine Wiederherstellungscodes. Bitte mit --zuruecksetzen.');

            return self::FAILURE;
        }
        ['link' => $link, 'code' => $code] = AccountSetups::issue($user, $isReset ? SetupPurpose::Reset : SetupPurpose::Recovery);
        $this->components->info('Link an die bisherige Adresse der Person, einmal gültig, '.config('shop.accounts.recovery_minutes').' Minuten:');
        $this->line($link);
        if ($code === null) {
            $this->components->info('Die Person bestätigt mit einem ihrer Wiederherstellungscodes.');
        } else {
            $this->components->info('Die Person bestätigt mit ihrem Passwort oder diesem Code. Den Code persönlich übergeben, nie zusammen mit dem Link:');
            $this->line($code);
        }

        return self::SUCCESS;
    }
}

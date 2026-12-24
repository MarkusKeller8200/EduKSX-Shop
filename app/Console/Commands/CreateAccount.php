<?php

namespace App\Console\Commands;

use App\Auth\AccountSetups;
use App\Enums\Role;
use App\Enums\SetupPurpose;
use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Data\Actor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Die erste Administration entsteht nur per Befehl auf dem Server, nie über die Website (KONZEPT-ANMELDUNG §3). */
class CreateAccount extends Command
{
    protected $signature = 'shop:konto-anlegen {email : E-Mail, zugleich Anmeldename} {name : Name der Person} {--rolle=reader : reader, editor, finance oder admin}';

    protected $description = 'Konto anlegen und den Aktivierungslink ausgeben; wiederholbar, bis die Person ein Passwort gesetzt hat';

    public function handle(): int
    {
        $data = ['email' => Str::lower(trim((string) $this->argument('email'))), 'name' => trim((string) $this->argument('name')), 'role' => (string) $this->option('rolle')];
        $validator = Validator::make($data, ['email' => ['required', 'email', 'max:254'], 'name' => ['required', 'max:120'], 'role' => [Rule::enum(Role::class)]]);
        if ($validator->fails()) {
            $this->components->error(implode(' ', $validator->errors()->all()));

            return self::FAILURE;
        }
        $user = User::query()->where('email', $data['email'])->first();
        // Ist ein Passwort gesetzt, braucht jeder neue Link einen zweiten Nachweis (PP6)
        if ($user !== null && ($user->password !== null || Passkeys::count($user->id) > 0 || $user->role->value !== $data['role'] || ! $user->isActive())) {
            $this->components->error('Dieses Konto gibt es schon. Neuer Zugang: shop:zugang-wiederherstellen, ohne Wiederherstellungscodes mit --zuruecksetzen.');

            return self::FAILURE;
        }
        if ($user === null) {
            $user = User::query()->create($data);
            LocalLogin::log('account.created', $user->organization_id, Actor::console(), ['user_id' => $user->id, 'role' => $data['role']]);
        }
        ['link' => $link] = AccountSetups::issue($user, SetupPurpose::Activation);
        $this->components->info('Aktivierungslink, einmal gültig, '.config('shop.accounts.activation_hours').' Stunden. Nur der Person selbst übergeben:');
        $this->line($link);

        return self::SUCCESS;
    }
}

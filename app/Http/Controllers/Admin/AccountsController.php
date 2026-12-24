<?php

namespace App\Http\Controllers\Admin;

use App\Auth\AccountSetups;
use App\Data\PersonalExport;
use App\Http\Controllers\Controller;
use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Data\Actor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Konten der eigenen Organisation; Anlegen und Zurücksetzen vorerst per Befehl auf dem Server. */
class AccountsController extends Controller
{
    public function index(): Response
    {
        $users = User::query()->orderBy('name')->orderBy('id')->get(['id', 'name', 'email', 'role', 'disabled_at']);
        // nur ob ein Passkey besteht, nie Bezeichnung oder letzte Nutzung (PK4)
        $ready = DB::table(Passkeys::TABLE)->whereIn('account_id', $users->modelKeys())->distinct()->pluck('account_id')->flip();

        return Inertia::render('admin/benutzer', [
            'users' => $users->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->label(),
                'is_active' => $user->isActive(),
                'has_passkey' => $ready->has($user->id),
                'is_me' => $user->is($this->me()),
            ])->all(),
        ]);
    }

    public function lock(User $user): RedirectResponse
    {
        abort_if($user->is($this->me()), 403);   // so bleibt immer ein Konto der Administration offen
        DB::transaction(function () use ($user): void {
            $user->update(['disabled_at' => now()]);
            AccountSetups::endSessions($user);
            AccountSetups::revoke($user);
            $this->log('account.locked', $user);
        });

        return redirect()->route('admin.accounts')->with('status', 'Konto gesperrt.');
    }

    public function unlock(User $user): RedirectResponse
    {
        $user->update(['disabled_at' => null]);
        $this->log('account.unlocked', $user);

        return redirect()->route('admin.accounts')->with('status', 'Konto freigegeben.');
    }

    /** Auskunft auf Gesuch per Brief (DB B8, AS4); über die Herausgabe entscheidet die zuständige Stelle. */
    public function export(User $user): JsonResponse
    {
        $this->log('export.personal_data', $user);

        return $this->json(PersonalExport::forAdministration($user));
    }

    private function log(string $action, User $user): void
    {
        LocalLogin::log($action, $user->organization_id, new Actor('user', $this->me()->id), ['user_id' => $user->id]);
    }
}

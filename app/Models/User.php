<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Lokales Konto (KONZEPT-ANMELDUNG, Modus local). Angemeldet wird nur mit Passkey; das Passwort ist der Rückfall für
 * das Einrichten eines neuen Passkeys und öffnet allein nichts (PP2). Geprüft wird immer das Recht (Gate), nie die Rolle.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $platform_id
 * @property string $name
 * @property string $email
 * @property string|null $password
 * @property Role $role
 * @property list<string>|null $recovery_codes
 * @property string|null $last_login_on
 * @property CarbonImmutable|null $disabled_at
 * @property int $lock_version
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToOrganization, HasFactory, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    protected $hidden = ['password', 'recovery_codes'];

    /** Ohne «angemeldet bleiben»: Die Sitzung endet nach den Fristen aus AN5. */
    protected $rememberTokenName = '';

    protected static function booted(): void
    {
        // Passkeys gehen mit dem Konto (PK7)
        static::deleted(fn (self $user) => Passkeys::forgetAccount($user->id));
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'recovery_codes' => 'array',
            'disabled_at' => 'immutable_datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->disabled_at === null;
    }

    /** @return list<string> */
    public function roleNames(): array
    {
        if (! $this->isActive()) {
            return [];
        }
        // je Anfrage nur einmal suchen, die Rechte werden mehrmals geprüft
        $key = "approver.{$this->id}";
        $request = request();
        if (! $request->attributes->has($key)) {
            $request->attributes->set($key, BudgetApprover::query()->current()->where('user_id', $this->id)->exists());
        }

        return $request->attributes->get($key) ? [$this->role->value, 'approver'] : [$this->role->value];
    }
}

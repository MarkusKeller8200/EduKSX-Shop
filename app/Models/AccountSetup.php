<?php

namespace App\Models;

use App\Enums\SetupPurpose;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksAuthor;
use Carbon\CarbonImmutable;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Offener Einrichtungslink eines Kontos, höchstens einer je Konto. Gespeichert sind nur Hashes; mit dem Einrichten des
 * Passkeys oder nach Ablauf wird die Zeile gelöscht.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $user_id
 * @property SetupPurpose $purpose
 * @property string $token_hash
 * @property string|null $code_hash
 * @property CarbonImmutable $expires_at
 */
class AccountSetup extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    protected $hidden = ['token_hash', 'code_hash'];

    protected function casts(): array
    {
        return ['purpose' => SetupPurpose::class, 'expires_at' => 'immutable_datetime'];
    }
}

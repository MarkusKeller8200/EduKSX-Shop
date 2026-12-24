<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use App\Support\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<User> Erfundene Konten, nur für Tests. */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::instanceId(),
            'name' => 'Lea Muster',
            'email' => Str::lower(Str::random(12)).'@schule.example',
            'password' => 'nur-fuer-tests-passwort',
            'role' => Role::Reader,
        ];
    }

    public function role(Role $role): static
    {
        return $this->state(['role' => $role]);
    }
}

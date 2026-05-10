<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static string $defaultPassword = 'Admin@2025';

    public function definition(): array
    {
        return [
            'name'               => fake()->name(),
            'email'              => fake()->unique()->safeEmail(),
            'email_verified_at'  => now(),
            'password'           => Hash::make(static::$defaultPassword),
            'role'               => 'agent',
            'remember_token'     => Str::random(10),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state([
            'name'  => 'Super Admin',
            'email' => 'superadmin@vigilances.cd',
            'role'  => 'super_admin',
        ]);
    }

    public function validateur(): static
    {
        return $this->state([
            'name'  => 'Validateur DPM',
            'email' => 'validateur@vigilances.cd',
            'role'  => 'validateur',
        ]);
    }

    public function agent(): static
    {
        return $this->state([
            'name'  => 'Agent Notificateur',
            'email' => 'agent@vigilances.cd',
            'role'  => 'agent',
        ]);
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }
}

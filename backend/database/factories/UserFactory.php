<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role_id' => fn () => Role::firstOrCreate(['name' => Role::CASHIER], ['display_name' => 'Cashier'])->id,
            'is_active' => true,
        ];
    }

    /** Give the user a role by name: User::factory()->role('admin'). */
    public function role(string $name): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['name' => $name], ['display_name' => ucfirst($name)])->id,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}

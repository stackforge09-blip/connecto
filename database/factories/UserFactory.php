<?php

namespace Database\Factories;

use App\Enums\UserStatus;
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
            'role_id' => fn () => Role::query()->firstOrCreate(
                ['slug' => Role::PUBLIC_VISITOR],
                ['name' => 'Public Visitor', 'is_system' => true]
            )->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+91'.fake()->numerify(fake()->randomElement(['6', '7', '8', '9']).'#########'),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'status' => UserStatus::Active,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => [
            'email_verified_at' => null,
            'phone_verified_at' => null,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::query()->firstOrCreate(
                ['slug' => Role::SUPER_ADMIN],
                ['name' => 'Super Admin', 'is_system' => true]
            )->id,
        ]);
    }

    public function businessOwner(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::query()->firstOrCreate(
                ['slug' => Role::BUSINESS_OWNER],
                ['name' => 'Business Owner', 'is_system' => true]
            )->id,
        ]);
    }

    public function publicVisitor(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::query()->firstOrCreate(
                ['slug' => Role::PUBLIC_VISITOR],
                ['name' => 'Public Visitor', 'is_system' => true]
            )->id,
        ]);
    }
}

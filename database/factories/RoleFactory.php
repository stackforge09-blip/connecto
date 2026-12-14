<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->jobTitle();

        return [
            'name' => $name,
            'slug' => Str::slug($name, '_'),
            'description' => fake()->sentence(),
            'is_system' => false,
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'name' => 'Super Admin',
            'slug' => Role::SUPER_ADMIN,
            'description' => 'Platform administrator with full moderation, verification, and system control.',
            'is_system' => true,
        ]);
    }

    public function businessOwner(): static
    {
        return $this->state(fn () => [
            'name' => 'Business Owner',
            'slug' => Role::BUSINESS_OWNER,
            'description' => 'Local merchant or service provider managing business listings and subscriptions.',
            'is_system' => true,
        ]);
    }

    public function publicVisitor(): static
    {
        return $this->state(fn () => [
            'name' => 'Public Visitor',
            'slug' => Role::PUBLIC_VISITOR,
            'description' => 'Registered consumer browsing local businesses and submitting inquiries.',
            'is_system' => true,
        ]);
    }
}

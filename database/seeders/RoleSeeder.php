<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'slug' => Role::SUPER_ADMIN,
                'name' => 'Super Admin',
                'description' => 'Platform administrator with full access to verification, moderation, billing, and configuration.',
                'is_system' => true,
            ],
            [
                'slug' => Role::BUSINESS_OWNER,
                'name' => 'Business Owner',
                'description' => 'Local business owner managing listings, microsite, catalog, QR codes, and inquiries.',
                'is_system' => true,
            ],
            [
                'slug' => Role::PUBLIC_VISITOR,
                'name' => 'Public Visitor',
                'description' => 'Registered consumer searching local businesses and submitting inquiries.',
                'is_system' => true,
            ],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(
                ['slug' => $role['slug']],
                $role
            );
        }
    }
}

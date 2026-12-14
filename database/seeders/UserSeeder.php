<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminRole = Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail();
        $ownerRole = Role::query()->where('slug', Role::BUSINESS_OWNER)->firstOrFail();
        $visitorRole = Role::query()->where('slug', Role::PUBLIC_VISITOR)->firstOrFail();

        User::query()->updateOrCreate(
            ['email' => 'admin@helpconnect.in'],
            [
                'role_id' => $superAdminRole->id,
                'name' => 'HelpConnect Super Admin',
                'phone' => '+919800000001',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'password' => Hash::make('Admin@HelpConnect123'),
                'status' => UserStatus::Active,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'owner@helpconnect.in'],
            [
                'role_id' => $ownerRole->id,
                'name' => 'Rajesh Sharma',
                'phone' => '+919820112233',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'password' => Hash::make('Owner@HelpConnect123'),
                'status' => UserStatus::Active,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'visitor@helpconnect.in'],
            [
                'role_id' => $visitorRole->id,
                'name' => 'Ananya Verma',
                'phone' => '+919811223344',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'password' => Hash::make('Visitor@HelpConnect123'),
                'status' => UserStatus::Active,
            ]
        );
    }
}

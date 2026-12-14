<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database in dependency order.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            MembershipPlanSeeder::class,
            PlatformSettingSeeder::class,
            IndianGeographySeeder::class,
            CategorySeeder::class,
            DemoDirectorySeeder::class,
            KolhapurBusinessSeeder::class,
        ]);
    }
}

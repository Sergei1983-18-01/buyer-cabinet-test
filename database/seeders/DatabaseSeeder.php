<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            SettingSeeder::class,
            DemoOrderSeeder::class,
        ]);

        if (app()->environment('local', 'testing')) {
            $this->call(DemoUserSeeder::class);
        } else {
            $this->call(AdminUserSeeder::class);
        }
    }
}

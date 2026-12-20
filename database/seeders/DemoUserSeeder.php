<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $password = config('auth.demo_password') ?: Str::random(24);
        $created = [];

        foreach (['admin', 'manager', 'user'] as $role) {
            $user = User::firstOrCreate(['email' => $role.'@example.com'], [
                'name' => ucfirst($role),
                'password' => $password,
                'is_active' => true,
                'locale' => 'ru',
            ]);

            if ($user->wasRecentlyCreated) {
                $user->assignRole($role);
                $created[] = $user->email;
            }
        }

        if ($created && app()->environment('local') && ! config('auth.demo_password')) {
            $this->command?->info('Новые учебные аккаунты ('.implode(', ', $created).') — пароль '.$password);
        }
    }
}

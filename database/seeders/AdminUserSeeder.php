<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 16) {
            throw new RuntimeException('Задайте ADMIN_EMAIL и ADMIN_PASSWORD (от 16 символов) перед первым запуском.');
        }

        $user = User::firstOrCreate(['email' => $email], [
            'name' => env('ADMIN_NAME', 'Admin'),
            'password' => $password,
            'is_active' => true,
        ]);

        if ($user->wasRecentlyCreated) {
            $user->assignRole('admin');
        } elseif (! $user->hasRole('admin')) {
            throw new RuntimeException('Этот email уже занят пользователем без роли admin.');
        }
    }
}

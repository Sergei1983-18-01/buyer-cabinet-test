<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'admin.access',
            'orders.view',
            'orders.update',
            'orders.invoice',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.change_status',
            'users.change_password',
            'settings.view',
            'settings.update',
            'telegram.view',
            'telegram.update',
            'telegram.webhook.manage',
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'audit_logs.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate('admin', 'web')->syncPermissions($permissions);
        Role::findOrCreate('manager', 'web')->syncPermissions([
            'admin.access',
            'orders.view',
            'orders.update',
            'orders.invoice',
            'users.view',
            'users.create',
            'users.update',
            'users.change_status',
        ]);
        Role::findOrCreate('user', 'web')->syncPermissions([]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

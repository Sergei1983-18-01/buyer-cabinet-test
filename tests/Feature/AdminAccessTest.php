<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_guest_cannot_access_admin_users(): void
    {
        $this->getJson('/api/v1/admin/users')->assertUnauthorized();
    }

    public function test_user_without_admin_access_gets_403_for_admin_users(): void
    {
        $user = User::query()->where('email', 'user@example.com')->firstOrFail();

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/users')->assertForbidden();
    }

    public function test_manager_can_access_admin_users(): void
    {
        $manager = User::query()->where('email', 'manager@example.com')->firstOrFail();

        Sanctum::actingAs($manager);

        $this->getJson('/api/v1/admin/users')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_manager_cannot_access_admin_role_permissions(): void
    {
        $manager = User::query()->where('email', 'manager@example.com')->firstOrFail();

        Sanctum::actingAs($manager);

        $this->getJson('/api/v1/admin/permissions')->assertForbidden();
    }

    public function test_admin_can_access_admin_roles(): void
    {
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/roles')
            ->assertOk()
            ->assertJsonIsArray()
            ->assertJsonFragment(['name' => 'admin']);
    }
}

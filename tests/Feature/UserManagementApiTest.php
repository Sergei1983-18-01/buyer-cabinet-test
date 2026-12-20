<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_admin_can_list_users(): void
    {
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/users')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_admin_can_create_user(): void
    {
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Created User',
            'email' => 'created@example.com',
            'password' => config('auth.demo_password'),
            'password_confirmation' => config('auth.demo_password'),
            'is_active' => true,
            'roles' => ['user'],
        ])
            ->assertCreated()
            ->assertJsonPath('user.email', 'created@example.com');

        $this->assertTrue(User::query()->where('email', 'created@example.com')->exists());
    }

    public function test_admin_cannot_delete_himself(): void
    {
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/admin/users/{$admin->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user']);
    }

    public function test_manager_can_list_users(): void
    {
        $manager = User::query()->where('email', 'manager@example.com')->firstOrFail();

        Sanctum::actingAs($manager);

        $this->getJson('/api/v1/admin/users')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_manager_cannot_delete_user_without_permission(): void
    {
        $manager = User::query()->where('email', 'manager@example.com')->firstOrFail();
        $user = User::query()->where('email', 'user@example.com')->firstOrFail();

        Sanctum::actingAs($manager);

        $this->deleteJson("/api/v1/admin/users/{$user->id}")->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_admin_can_login(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => config('auth.demo_password'),
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure(['message', 'token', 'user' => ['id', 'email', 'roles', 'permissions']])
            ->assertJsonPath('user.email', 'admin@example.com')
            ->assertJsonPath('user.roles.0', 'admin');
    }

    public function test_me_returns_authenticated_user(): void
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => config('auth.demo_password'),
        ])->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@example.com')
            ->assertJsonPath('user.roles.0', 'admin');
    }

    public function test_invalid_password_fails(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => bin2hex(random_bytes(16)),
        ])->assertUnprocessable();
    }

    public function test_logout_works(): void
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => config('auth.demo_password'),
        ])->json('token');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonStructure(['message']);
    }

    public function test_registration_is_forbidden_when_setting_is_disabled(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => config('auth.demo_password'),
            'password_confirmation' => config('auth.demo_password'),
        ])->assertForbidden();
    }

    public function test_enabled_registration_creates_plain_user_without_admin_access(): void
    {
        app(SettingsService::class)->set('general.registration_enabled', true, 'boolean', 'general', false);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => config('auth.demo_password'),
            'password_confirmation' => config('auth.demo_password'),
        ]);

        $response
            ->assertCreated()
            ->assertJsonStructure(['message', 'token', 'user' => ['id', 'email', 'roles', 'permissions']])
            ->assertJsonPath('user.roles.0', 'user');

        $this->assertNotContains('admin.access', $response->json('user.permissions'));
        $this->assertTrue(User::query()->where('email', 'new@example.com')->exists());
    }
}

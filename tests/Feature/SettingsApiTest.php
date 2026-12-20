<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SettingsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_public_settings_endpoint_works(): void
    {
        $this->getJson('/api/v1/app/settings')
            ->assertOk()
            ->assertJsonStructure([
                'settings' => [
                    'app_name',
                    'app_description',
                    'default_locale',
                    'registration_enabled',
                    'logo_url',
                    'favicon_url',
                ],
            ])
            ->assertJsonPath('settings.app_name', 'Panel')
            ->assertJsonPath('settings.default_locale', 'ru')
            ->assertJsonPath('settings.registration_enabled', false);
    }

    public function test_admin_can_get_admin_settings(): void
    {
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/settings')
            ->assertOk()
            ->assertJsonStructure(['settings']);
    }

    public function test_manager_cannot_get_admin_settings_without_permission(): void
    {
        $manager = User::query()->where('email', 'manager@example.com')->firstOrFail();

        Sanctum::actingAs($manager);

        $this->getJson('/api/v1/admin/settings')->assertForbidden();
    }
}

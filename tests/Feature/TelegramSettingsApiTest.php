<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TelegramSettingsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_guest_cannot_access_admin_telegram_settings(): void
    {
        $this->getJson('/api/v1/admin/telegram/settings')->assertUnauthorized();
    }

    public function test_manager_without_telegram_view_gets_403(): void
    {
        $manager = User::query()->where('email', 'manager@example.com')->firstOrFail();

        Sanctum::actingAs($manager);

        $this->getJson('/api/v1/admin/telegram/settings')->assertForbidden();
    }

    public function test_admin_can_get_telegram_settings(): void
    {
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/telegram/settings')
            ->assertOk()
            ->assertJsonStructure([
                'settings' => [
                    'bot_enabled',
                    'bot_token',
                    'bot_token_exists',
                    'bot_username',
                    'webhook_base_url',
                    'webhook_path',
                    'webhook_url',
                    'webhook_secret_token_exists',
                    'webhook_set_at',
                    'webhook_last_info',
                ],
            ]);
    }

    public function test_admin_can_update_webhook_base_url_and_path(): void
    {
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        Sanctum::actingAs($admin);

        $this->patchJson('/api/v1/admin/telegram/settings', [
            'webhook_base_url' => 'https://example.test',
            'webhook_path' => '/api/v1/telegram/webhook',
        ])
            ->assertOk()
            ->assertJsonPath('settings.webhook_base_url', 'https://example.test')
            ->assertJsonPath('settings.webhook_path', '/api/v1/telegram/webhook')
            ->assertJsonPath('settings.webhook_url', 'https://example.test/api/v1/telegram/webhook');
    }

    public function test_public_settings_endpoint_does_not_expose_telegram_secrets(): void
    {
        $botToken = bin2hex(random_bytes(16));
        $webhookToken = bin2hex(random_bytes(16));
        app(SettingsService::class)->set('telegram.bot_token', $botToken, 'string', 'telegram', false);
        app(SettingsService::class)->set('telegram.webhook_secret_token', $webhookToken, 'string', 'telegram', false);

        $response = $this->getJson('/api/v1/app/settings')
            ->assertOk();

        $response->assertJsonMissingPath('settings.telegram.bot_token');
        $response->assertJsonMissingPath('settings.telegram.webhook_secret_token');
        $response->assertJsonMissing([$botToken, $webhookToken]);
    }
}

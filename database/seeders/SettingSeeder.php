<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            ['key' => 'general.app_name', 'value' => 'Panel', 'type' => 'string', 'group' => 'general', 'is_public' => true],
            ['key' => 'general.app_description', 'value' => 'Admin panel', 'type' => 'string', 'group' => 'general', 'is_public' => true],
            ['key' => 'general.default_locale', 'value' => 'ru', 'type' => 'string', 'group' => 'general', 'is_public' => true],
            ['key' => 'general.timezone', 'value' => 'Asia/Almaty', 'type' => 'string', 'group' => 'general', 'is_public' => false],
            ['key' => 'general.admin_email', 'value' => env('ADMIN_EMAIL', 'admin@example.com'), 'type' => 'string', 'group' => 'general', 'is_public' => false],
            ['key' => 'general.registration_enabled', 'value' => false, 'type' => 'boolean', 'group' => 'general', 'is_public' => false],
            ['key' => 'branding.logo', 'value' => null, 'type' => 'string', 'group' => 'branding', 'is_public' => true],
            ['key' => 'branding.favicon', 'value' => null, 'type' => 'string', 'group' => 'branding', 'is_public' => true],
            ['key' => 'telegram.bot_enabled', 'value' => false, 'type' => 'boolean', 'group' => 'telegram', 'is_public' => false],
            ['key' => 'telegram.bot_token', 'value' => null, 'type' => 'string', 'group' => 'telegram', 'is_public' => false],
            ['key' => 'telegram.bot_username', 'value' => null, 'type' => 'string', 'group' => 'telegram', 'is_public' => false],
            ['key' => 'telegram.webhook_base_url', 'value' => null, 'type' => 'string', 'group' => 'telegram', 'is_public' => false],
            ['key' => 'telegram.webhook_path', 'value' => '/api/v1/telegram/webhook', 'type' => 'string', 'group' => 'telegram', 'is_public' => false],
            ['key' => 'telegram.webhook_secret_token', 'value' => null, 'type' => 'string', 'group' => 'telegram', 'is_public' => false],
            ['key' => 'telegram.webhook_set_at', 'value' => null, 'type' => 'string', 'group' => 'telegram', 'is_public' => false],
            ['key' => 'telegram.webhook_last_info', 'value' => null, 'type' => 'json', 'group' => 'telegram', 'is_public' => false],
            ['key' => 'telegram.channel_enabled', 'value' => false, 'type' => 'boolean', 'group' => 'telegram', 'is_public' => false],
        ];

        foreach ($settings as $setting) {
            $model = Setting::query()->firstOrNew(['key' => $setting['key']]);

            if (! $model->exists) {
                $model->value = ['value' => $setting['value']];
            }

            $model->type = $setting['type'];
            $model->group = $setting['group'];
            $model->is_public = $setting['is_public'];
            $model->save();
        }
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpdateSettingFaviconRequest;
use App\Http\Requests\Api\V1\Admin\UpdateSettingLogoRequest;
use App\Http\Requests\Api\V1\Admin\UpdateSettingsRequest;
use App\Services\AuditLogger;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function __construct(private readonly SettingsService $settings) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'settings' => $this->settingsPayload(),
        ]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $definitions = [
            'general.app_name' => ['type' => 'string', 'group' => 'general', 'public' => true],
            'general.app_description' => ['type' => 'string', 'group' => 'general', 'public' => true],
            'general.default_locale' => ['type' => 'string', 'group' => 'general', 'public' => true],
            'general.timezone' => ['type' => 'string', 'group' => 'general', 'public' => false],
            'general.admin_email' => ['type' => 'string', 'group' => 'general', 'public' => false],
            'general.registration_enabled' => ['type' => 'boolean', 'group' => 'general', 'public' => false],
            'telegram.bot_enabled' => ['type' => 'boolean', 'group' => 'telegram', 'public' => false],
            'telegram.channel_enabled' => ['type' => 'boolean', 'group' => 'telegram', 'public' => false],
        ];

        foreach ($definitions as $key => $definition) {
            if (Arr::has($validated, $key)) {
                $this->settings->set(
                    $key,
                    Arr::get($validated, $key),
                    $definition['type'],
                    $definition['group'],
                    $definition['public'],
                );
            }
        }

        app(AuditLogger::class)->log('settings.updated', null, [
            'keys' => array_keys(Arr::dot($validated)),
        ], 'Settings updated');

        return response()->json([
            'message' => __('api.settings.updated'),
            'settings' => $this->settingsPayload(),
        ]);
    }

    public function uploadLogo(UpdateSettingLogoRequest $request): JsonResponse
    {
        $oldLogo = $this->settings->get('branding.logo');
        $path = $this->uploadBrandingAsset($request->file('logo'), 'branding.logo', 'settings/logo', 'logo');

        app(AuditLogger::class)->log('settings.logo_updated', null, [
            'old_logo' => $oldLogo,
            'logo' => $path,
        ], 'Settings logo updated');

        return response()->json([
            'message' => __('api.settings.logo_updated'),
            'settings' => $this->settingsPayload(),
        ]);
    }

    public function uploadFavicon(UpdateSettingFaviconRequest $request): JsonResponse
    {
        $oldFavicon = $this->settings->get('branding.favicon');
        $path = $this->uploadBrandingAsset($request->file('favicon'), 'branding.favicon', 'settings/favicon', 'favicon');

        app(AuditLogger::class)->log('settings.favicon_updated', null, [
            'old_favicon' => $oldFavicon,
            'favicon' => $path,
        ], 'Settings favicon updated');

        return response()->json([
            'message' => __('api.settings.favicon_updated'),
            'settings' => $this->settingsPayload(),
        ]);
    }

    public function deleteLogo(): JsonResponse
    {
        $oldLogo = $this->settings->get('branding.logo');

        $this->deleteBrandingAsset('branding.logo');

        app(AuditLogger::class)->log('settings.logo_deleted', null, [
            'old_logo' => $oldLogo,
        ], 'Settings logo deleted');

        return response()->json([
            'message' => __('api.settings.logo_deleted'),
            'settings' => $this->settingsPayload(),
        ]);
    }

    public function deleteFavicon(): JsonResponse
    {
        $oldFavicon = $this->settings->get('branding.favicon');

        $this->deleteBrandingAsset('branding.favicon');

        app(AuditLogger::class)->log('settings.favicon_deleted', null, [
            'old_favicon' => $oldFavicon,
        ], 'Settings favicon deleted');

        return response()->json([
            'message' => __('api.settings.favicon_deleted'),
            'settings' => $this->settingsPayload(),
        ]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function settingsPayload(): array
    {
        $logo = $this->settings->get('branding.logo');
        $favicon = $this->settings->get('branding.favicon');

        return [
            'general' => [
                'app_name' => $this->settings->get('general.app_name', 'Panel'),
                'app_description' => $this->settings->get('general.app_description', 'Admin panel'),
                'default_locale' => $this->settings->get('general.default_locale', 'ru'),
                'timezone' => $this->settings->get('general.timezone', 'Asia/Almaty'),
                'admin_email' => $this->settings->get('general.admin_email', 'admin@example.com'),
                'registration_enabled' => $this->settings->get('general.registration_enabled', false),
            ],
            'branding' => [
                'logo' => $logo,
                'logo_url' => $logo ? Storage::disk('public')->url($logo) : null,
                'favicon' => $favicon,
                'favicon_url' => $favicon ? Storage::disk('public')->url($favicon) : null,
            ],
            'telegram' => [
                'bot_enabled' => $this->settings->get('telegram.bot_enabled', false),
                'channel_enabled' => $this->settings->get('telegram.channel_enabled', false),
            ],
        ];
    }

    private function uploadBrandingAsset(UploadedFile $file, string $key, string $directory, string $prefix): string
    {
        $oldPath = $this->settings->get($key);

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs(
            $directory,
            $prefix.'_'.time().'.'.$extension,
            'public',
        );

        $this->settings->set($key, $path, 'string', 'branding', true);

        return $path;
    }

    private function deleteBrandingAsset(string $key): void
    {
        $oldPath = $this->settings->get($key);

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->settings->set($key, null, 'string', 'branding', true);
    }
}

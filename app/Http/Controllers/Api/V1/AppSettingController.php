<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class AppSettingController extends Controller
{
    public function __construct(private readonly SettingsService $settings) {}

    public function index(): JsonResponse
    {
        $logo = $this->settings->get('branding.logo');
        $favicon = $this->settings->get('branding.favicon');

        return response()->json([
            'settings' => [
                'app_name' => $this->settings->get('general.app_name', 'Panel'),
                'app_description' => $this->settings->get('general.app_description', 'Admin panel'),
                'default_locale' => $this->settings->get('general.default_locale', 'ru'),
                'registration_enabled' => $this->settings->get('general.registration_enabled', false),
                'logo_url' => $logo ? Storage::disk('public')->url($logo) : null,
                'favicon_url' => $favicon ? Storage::disk('public')->url($favicon) : null,
            ],
        ]);
    }
}

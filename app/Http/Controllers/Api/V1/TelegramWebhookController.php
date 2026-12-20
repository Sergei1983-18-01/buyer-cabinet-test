<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class TelegramWebhookController extends Controller
{
    public function __construct(private readonly SettingsService $settings) {}

    public function handle(Request $request): JsonResponse
    {
        $secretToken = $this->settings->get('telegram.webhook_secret_token');

        if ($secretToken && ! hash_equals((string) $secretToken, (string) $request->header('X-Telegram-Bot-Api-Secret-Token', ''))) {
            return response()->json([
                'message' => __('api.telegram.webhook_forbidden'),
            ], Response::HTTP_FORBIDDEN);
        }

        $message = $request->input('message') ?: $request->input('edited_message') ?: [];

        Log::info('Telegram webhook update received', [
            'update_id' => $request->input('update_id'),
            'message_text' => data_get($message, 'text'),
            'telegram_user_id' => data_get($message, 'from.id'),
        ]);

        return response()->json(['ok' => true]);
    }
}

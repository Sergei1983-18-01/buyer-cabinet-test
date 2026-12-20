<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpdateTelegramSettingsRequest;
use App\Services\AuditLogger;
use App\Services\SettingsService;
use App\Services\Telegram\TelegramBotApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TelegramSettingController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly TelegramBotApi $telegram,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'settings' => $this->settingsPayload(),
        ]);
    }

    public function update(UpdateTelegramSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (Arr::has($validated, 'bot_enabled')) {
            $this->settings->set('telegram.bot_enabled', (bool) $validated['bot_enabled'], 'boolean', 'telegram', false);
        }

        if ($request->boolean('clear_bot_token')) {
            $this->settings->set('telegram.bot_token', null, 'string', 'telegram', false);
        } elseif ($request->has('bot_token') && filled($validated['bot_token'] ?? null)) {
            $this->settings->set('telegram.bot_token', $validated['bot_token'], 'string', 'telegram', false);
        }

        foreach (['bot_username', 'webhook_base_url', 'webhook_path'] as $field) {
            if (Arr::has($validated, $field)) {
                $this->settings->set("telegram.{$field}", $validated[$field], 'string', 'telegram', false);
            }
        }

        if ($request->boolean('regenerate_secret_token')) {
            $this->settings->set('telegram.webhook_secret_token', $this->newSecretToken(), 'string', 'telegram', false);
        } elseif ($request->has('webhook_secret_token') && filled($validated['webhook_secret_token'] ?? null)) {
            $this->settings->set('telegram.webhook_secret_token', $validated['webhook_secret_token'], 'string', 'telegram', false);
        }

        app(AuditLogger::class)->log('telegram.settings_updated', null, [
            'keys' => $this->safeAuditKeys($validated),
            'clear_bot_token' => $request->boolean('clear_bot_token'),
            'regenerate_secret_token' => $request->boolean('regenerate_secret_token'),
        ], 'Telegram settings updated');

        return response()->json([
            'message' => __('api.telegram.settings_updated'),
            'settings' => $this->settingsPayload(),
        ]);
    }

    public function testBot(): JsonResponse
    {
        $botToken = $this->botToken();

        if (! $botToken) {
            return $this->error(__('api.telegram.bot_token_required'), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $response = $this->telegram->getMe($botToken);
        } catch (Throwable $exception) {
            return $this->error($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $bot = is_array($response['result'] ?? null) ? $response['result'] : [];

        if (filled($bot['username'] ?? null)) {
            $this->settings->set('telegram.bot_username', $bot['username'], 'string', 'telegram', false);
        }

        app(AuditLogger::class)->log('telegram.bot_tested', null, [
            'bot_id' => $bot['id'] ?? null,
            'username' => $bot['username'] ?? null,
        ], 'Telegram bot tested');

        return response()->json([
            'message' => __('api.telegram.bot_test_success'),
            'bot' => $bot,
            'settings' => $this->settingsPayload(),
        ]);
    }

    public function setWebhook(): JsonResponse
    {
        $botToken = $this->botToken();

        if (! $botToken) {
            return $this->error(__('api.telegram.bot_token_required'), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $webhookUrl = $this->webhookUrl();

        if (! $webhookUrl || ! Str::startsWith($webhookUrl, 'https://')) {
            return $this->error(__('api.telegram.webhook_https_required'), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $secretToken = $this->settings->get('telegram.webhook_secret_token');

        if (! $secretToken) {
            $secretToken = $this->newSecretToken();
            $this->settings->set('telegram.webhook_secret_token', $secretToken, 'string', 'telegram', false);
        }

        try {
            $this->telegram->setWebhook($botToken, $webhookUrl, $secretToken);
            $this->settings->set('telegram.webhook_set_at', now()->toISOString(), 'string', 'telegram', false);
            $infoResponse = $this->telegram->getWebhookInfo($botToken);
        } catch (Throwable $exception) {
            return $this->error($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $info = is_array($infoResponse['result'] ?? null) ? $infoResponse['result'] : [];
        $this->settings->set('telegram.webhook_last_info', $info, 'json', 'telegram', false);

        app(AuditLogger::class)->log('telegram.webhook_set', null, [
            'webhook_url' => $webhookUrl,
        ], 'Telegram webhook set');

        return response()->json([
            'message' => __('api.telegram.webhook_set'),
            'settings' => $this->settingsPayload(),
        ]);
    }

    public function deleteWebhook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'drop_pending_updates' => ['nullable', 'boolean'],
        ]);

        $botToken = $this->botToken();

        if (! $botToken) {
            return $this->error(__('api.telegram.bot_token_required'), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $this->telegram->deleteWebhook($botToken, (bool) ($validated['drop_pending_updates'] ?? false));
            $this->settings->set('telegram.webhook_set_at', null, 'string', 'telegram', false);
            $infoResponse = $this->telegram->getWebhookInfo($botToken);
        } catch (Throwable $exception) {
            return $this->error($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $info = is_array($infoResponse['result'] ?? null) ? $infoResponse['result'] : [];
        $this->settings->set('telegram.webhook_last_info', $info, 'json', 'telegram', false);

        app(AuditLogger::class)->log('telegram.webhook_deleted', null, [
            'drop_pending_updates' => (bool) ($validated['drop_pending_updates'] ?? false),
        ], 'Telegram webhook deleted');

        return response()->json([
            'message' => __('api.telegram.webhook_deleted'),
            'settings' => $this->settingsPayload(),
        ]);
    }

    public function info(): JsonResponse
    {
        $botToken = $this->botToken();

        if (! $botToken) {
            return $this->error(__('api.telegram.bot_token_required'), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $response = $this->telegram->getWebhookInfo($botToken);
        } catch (Throwable $exception) {
            return $this->error($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $info = is_array($response['result'] ?? null) ? $response['result'] : [];
        $this->settings->set('telegram.webhook_last_info', $info, 'json', 'telegram', false);

        app(AuditLogger::class)->log('telegram.webhook_info_loaded', null, [], 'Telegram webhook info loaded');

        return response()->json([
            'message' => __('api.telegram.webhook_info_loaded'),
            'info' => $info,
            'settings' => $this->settingsPayload(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function settingsPayload(): array
    {
        $botToken = $this->botToken();
        $secretToken = $this->settings->get('telegram.webhook_secret_token');

        return [
            'bot_enabled' => $this->settings->get('telegram.bot_enabled', false),
            'bot_token' => $botToken ? $this->maskToken($botToken) : null,
            'bot_token_exists' => filled($botToken),
            'bot_username' => $this->settings->get('telegram.bot_username'),
            'webhook_base_url' => $this->settings->get('telegram.webhook_base_url'),
            'webhook_path' => $this->settings->get('telegram.webhook_path', '/api/v1/telegram/webhook'),
            'webhook_url' => $this->webhookUrl(),
            'webhook_secret_token_exists' => filled($secretToken),
            'webhook_set_at' => $this->settings->get('telegram.webhook_set_at'),
            'webhook_last_info' => $this->settings->get('telegram.webhook_last_info'),
        ];
    }

    private function botToken(): ?string
    {
        $token = $this->settings->get('telegram.bot_token');

        return filled($token) ? (string) $token : null;
    }

    private function webhookUrl(): ?string
    {
        $baseUrl = $this->settings->get('telegram.webhook_base_url');
        $path = $this->settings->get('telegram.webhook_path', '/api/v1/telegram/webhook');

        if (! $baseUrl) {
            return null;
        }

        return rtrim((string) $baseUrl, '/').'/'.ltrim((string) $path, '/');
    }

    private function maskToken(string $token): string
    {
        $prefix = Str::before($token, ':');

        return $prefix !== '' && $prefix !== $token ? "{$prefix}:***masked***" : '***masked***';
    }

    private function newSecretToken(): string
    {
        return Str::random(32);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int, string>
     */
    private function safeAuditKeys(array $validated): array
    {
        return collect(array_keys($validated))
            ->reject(fn (string $key): bool => in_array($key, ['bot_token', 'webhook_secret_token'], true))
            ->values()
            ->all();
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json([
            'message' => $message,
        ], $status);
    }
}

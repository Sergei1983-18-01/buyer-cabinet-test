<?php

namespace App\Services\Telegram;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramBotApi
{
    /**
     * @return array<string, mixed>
     */
    public function getMe(string $botToken): array
    {
        return $this->request($botToken, 'getMe');
    }

    /**
     * @return array<string, mixed>
     */
    public function setWebhook(string $botToken, string $url, ?string $secretToken = null): array
    {
        $payload = ['url' => $url];

        if (filled($secretToken)) {
            $payload['secret_token'] = $secretToken;
        }

        return $this->request($botToken, 'setWebhook', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteWebhook(string $botToken, bool $dropPendingUpdates = false): array
    {
        return $this->request($botToken, 'deleteWebhook', [
            'drop_pending_updates' => $dropPendingUpdates,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getWebhookInfo(string $botToken): array
    {
        return $this->request($botToken, 'getWebhookInfo');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function request(string $botToken, string $method, array $payload = []): array
    {
        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->post("https://api.telegram.org/bot{$botToken}/{$method}", $payload);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Telegram API connection failed.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException("Telegram API request {$method} failed with HTTP {$response->status()}.");
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException("Telegram API request {$method} returned an invalid response.");
        }

        if (($data['ok'] ?? false) !== true) {
            $description = is_string($data['description'] ?? null) ? $data['description'] : 'Unknown Telegram API error.';

            throw new RuntimeException("Telegram API request {$method} failed: {$description}");
        }

        return $data;
    }
}

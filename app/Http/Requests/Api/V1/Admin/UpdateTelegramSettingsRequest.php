<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTelegramSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'bot_enabled' => ['nullable', 'boolean'],
            'bot_token' => ['nullable', 'string', 'max:255'],
            'bot_username' => ['nullable', 'string', 'max:255'],
            'webhook_base_url' => ['nullable', 'url', 'max:1000'],
            'webhook_path' => ['nullable', 'string', 'max:255'],
            'webhook_secret_token' => ['nullable', 'string', 'min:1', 'max:256', 'regex:/^[A-Za-z0-9_-]+$/'],
            'clear_bot_token' => ['nullable', 'boolean'],
            'regenerate_secret_token' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bot_token.string' => __('api.validation.telegram_bot_token'),
            'bot_token.max' => __('api.validation.telegram_bot_token'),
            'webhook_base_url.url' => __('api.validation.telegram_webhook_base_url'),
            'webhook_base_url.max' => __('api.validation.telegram_webhook_base_url'),
            'webhook_path.string' => __('api.validation.telegram_webhook_path'),
            'webhook_path.max' => __('api.validation.telegram_webhook_path'),
            'webhook_secret_token.min' => __('api.validation.telegram_secret_token'),
            'webhook_secret_token.max' => __('api.validation.telegram_secret_token'),
            'webhook_secret_token.regex' => __('api.validation.telegram_secret_token'),
        ];
    }
}

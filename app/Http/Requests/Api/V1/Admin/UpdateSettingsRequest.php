<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'general' => ['sometimes', 'array'],
            'general.app_name' => ['nullable', 'string', 'max:255'],
            'general.app_description' => ['nullable', 'string', 'max:1000'],
            'general.default_locale' => ['nullable', 'string', 'in:ru,en'],
            'general.timezone' => ['nullable', 'string', 'max:100'],
            'general.admin_email' => ['nullable', 'email', 'max:255'],
            'general.registration_enabled' => ['nullable', 'boolean'],
            'telegram' => ['sometimes', 'array'],
            'telegram.bot_enabled' => ['nullable', 'boolean'],
            'telegram.channel_enabled' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'general.app_name.string' => __('api.validation.settings_app_name'),
            'general.app_name.max' => __('api.validation.settings_app_name'),
            'general.default_locale.in' => __('api.validation.settings_default_locale'),
            'general.admin_email.email' => __('api.validation.settings_admin_email'),
            'general.admin_email.max' => __('api.validation.settings_admin_email'),
        ];
    }
}

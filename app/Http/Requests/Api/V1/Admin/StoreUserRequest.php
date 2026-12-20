<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50', 'unique:users,phone'],
            'gender' => ['nullable', 'string', Rule::in(['male', 'female', 'other'])],
            'locale' => ['nullable', 'string', Rule::in(['ru', 'en'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['boolean'],
            'roles' => ['required', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'telegram_id' => ['nullable', 'string', 'max:255'],
            'telegram_username' => ['nullable', 'string', 'max:255'],
            'telegram_first_name' => ['nullable', 'string', 'max:255'],
            'telegram_last_name' => ['nullable', 'string', 'max:255'],
            'telegram_photo_url' => ['nullable', 'string', 'max:1000'],
            'telegram_bot_connected_at' => ['nullable', 'date'],
            'telegram_channel_id' => ['nullable', 'string', 'max:255'],
            'telegram_channel_username' => ['nullable', 'string', 'max:255'],
            'telegram_channel_title' => ['nullable', 'string', 'max:255'],
            'telegram_channel_connected_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('api.validation.name_required'),
            'email.required' => __('api.validation.email_required'),
            'email.email' => __('api.validation.email_invalid'),
            'email.unique' => __('api.validation.email_unique'),
            'password.required' => __('api.validation.password_required'),
            'password.min' => __('api.validation.password_min'),
            'password.confirmed' => __('api.validation.password_confirmed'),
            'roles.required' => __('api.validation.roles_required'),
            'roles.array' => __('api.validation.roles_invalid'),
            'roles.*.exists' => __('api.validation.roles_invalid'),
            'is_active.boolean' => __('api.validation.is_active_boolean'),
        ];
    }
}

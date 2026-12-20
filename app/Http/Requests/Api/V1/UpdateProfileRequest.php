<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()),
            ],
            'phone' => ['nullable', 'string', 'max:50', Rule::unique('users', 'phone')->ignore($this->user())],
            'gender' => ['nullable', 'string', Rule::in(['male', 'female', 'other'])],
            'locale' => ['nullable', 'string', Rule::in(['ru', 'en'])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('api.validation.name_required'),
            'email.required' => __('api.validation.email_required'),
            'email.email' => __('api.validation.email_invalid'),
            'email.unique' => __('api.validation.email_unique'),
            'phone.unique' => __('api.validation.phone_unique'),
        ];
    }
}

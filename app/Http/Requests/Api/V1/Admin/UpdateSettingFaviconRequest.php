<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingFaviconRequest extends FormRequest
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
            'favicon' => ['required', 'file', 'mimes:ico,png,svg,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'favicon.required' => __('api.validation.favicon_required'),
            'favicon.file' => __('api.validation.favicon_file'),
            'favicon.mimes' => __('api.validation.favicon_mimes'),
            'favicon.max' => __('api.validation.favicon_max'),
        ];
    }
}

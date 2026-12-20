<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'middle_name' => $this->middle_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'gender' => $this->gender,
            'avatar' => $this->avatar,
            'avatar_url' => $this->avatar ? Storage::disk('public')->url($this->avatar) : null,
            'locale' => $this->locale ?: config('app.locale'),
            'is_active' => $this->is_active,
            'last_login_at' => $this->last_login_at,
            'email_verified_at' => $this->email_verified_at,
            'telegram_id' => $this->telegram_id,
            'telegram_username' => $this->telegram_username,
            'telegram_first_name' => $this->telegram_first_name,
            'telegram_last_name' => $this->telegram_last_name,
            'telegram_photo_url' => $this->telegram_photo_url,
            'telegram_bot_connected_at' => $this->telegram_bot_connected_at,
            'telegram_channel_id' => $this->telegram_channel_id,
            'telegram_channel_username' => $this->telegram_channel_username,
            'telegram_channel_title' => $this->telegram_channel_title,
            'telegram_channel_connected_at' => $this->telegram_channel_connected_at,
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->values()),
            'permissions' => $this->when($request->user()?->is($this->resource), fn () => $this->getAllPermissions()->pluck('name')->values()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

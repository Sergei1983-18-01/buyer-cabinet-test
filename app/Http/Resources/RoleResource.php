<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class RoleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $systemRoles = ['admin', 'manager', 'user'];

        return [
            'id' => $this->id,
            'name' => $this->name,
            'label' => Str::of($this->name)->replace('_', ' ')->headline()->toString(),
            'guard_name' => $this->guard_name,
            'is_system' => in_array($this->name, $systemRoles, true),
            'permissions' => $this->permissions
                ->pluck('name')
                ->sort()
                ->values(),
            'users_count' => (int) ($this->users_count ?? 0),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

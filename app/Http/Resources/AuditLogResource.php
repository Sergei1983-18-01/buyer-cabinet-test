<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class AuditLogResource extends JsonResource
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
            'action' => $this->action,
            'description' => $this->description,
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            'subject_label' => $this->subjectLabel(),
            'properties' => $this->properties ?? [],
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'user' => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ] : null,
            'created_at' => $this->created_at,
        ];
    }

    private function subjectLabel(): ?string
    {
        if (! $this->subject_type || ! $this->subject_id) {
            return null;
        }

        return Str::of(class_basename($this->subject_type))->headline()->toString().' #'.$this->subject_id;
    }
}

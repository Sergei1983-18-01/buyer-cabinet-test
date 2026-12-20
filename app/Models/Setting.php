<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
            'is_public' => 'boolean',
        ];
    }

    public function getValue(): mixed
    {
        $value = $this->value['value'] ?? null;

        return match ($this->type) {
            'boolean' => (bool) $value,
            'integer' => $value === null ? null : (int) $value,
            'array', 'json' => $value,
            default => $value === null ? null : (string) $value,
        };
    }

    public function setValue(mixed $value, ?string $type = null): void
    {
        $this->value = ['value' => $value];

        if ($type !== null) {
            $this->type = $type;
        }
    }
}

<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class SettingsService
{
    public function get(string $key, mixed $default = null): mixed
    {
        $setting = Setting::query()->where('key', $key)->first();

        return $setting ? $setting->getValue() : $default;
    }

    public function set(
        string $key,
        mixed $value,
        string $type = 'string',
        ?string $group = null,
        bool $isPublic = false,
    ): Setting {
        return Setting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => ['value' => $value],
                'type' => $type,
                'group' => $group,
                'is_public' => $isPublic,
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function all(?string $group = null): array
    {
        return $this->query($group)
            ->get()
            ->mapWithKeys(fn (Setting $setting): array => [$setting->key => $setting->getValue()])
            ->all();
    }

    /**
     * @return Collection<int, Setting>
     */
    public function publicSettings(): Collection
    {
        return $this->query()
            ->where('is_public', true)
            ->get();
    }

    private function query(?string $group = null): Builder
    {
        return Setting::query()
            ->when($group, fn ($query) => $query->where('group', $group))
            ->orderBy('key');
    }
}

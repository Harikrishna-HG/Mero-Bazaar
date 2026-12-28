<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SettingsService
{
    /** @var array<string, array{value: mixed, type: string, group: string, is_public: bool}>|null */
    private ?array $cache = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function integer(string $key, int $default = 0): int
    {
        $value = $this->get($key, $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function boolean(string $key, bool $default = false): bool
    {
        $value = $this->get($key, $default);
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
        }

        return (bool) $value;
    }

    public function arrayValue(string $key, array $default = []): array
    {
        $value = $this->get($key, $default);
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $this->cache = [];
        try {
            if (! Schema::hasTable('settings')) {
                return $this->cache;
            }

            foreach (Setting::all() as $setting) {
                $this->cache[$setting->key] = $this->decodeValue($setting->value, $setting->type);
            }
        } catch (Throwable) {
            $this->cache = [];
        }

        return $this->cache;
    }

    /**
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            $result = [];
            foreach (Setting::where('group', $group)->get() as $setting) {
                $result[$setting->key] = $this->decodeValue($setting->value, $setting->type);
            }

            return $result;
        } catch (Throwable) {
            return [];
        }
    }

    public function set(string $key, mixed $value, string $type = 'string', string $group = 'general', bool $isPublic = true, ?int $userId = null): Setting
    {
        $encoded = $this->encodeValue($value, $type);

        $setting = Setting::updateOrCreate(
            ['key' => $key],
            [
                'value' => $encoded,
                'type' => $type,
                'group' => $group,
                'is_public' => $isPublic,
                'updated_by' => $userId ?? auth()->id(),
            ]
        );

        $this->forget();

        return $setting;
    }

    public function putMany(array $values, string $group, bool $isPublic = true, ?int $userId = null, array $types = []): void
    {
        foreach ($values as $key => $value) {
            $type = $types[$key] ?? (is_array($value) ? 'json' : (is_bool($value) ? 'boolean' : (is_int($value) ? 'integer' : 'string')));
            $this->set((string) $key, $value, $type, $group, $isPublic, $userId);
        }
    }

    public function forget(): void
    {
        $this->cache = null;
    }

    private function encodeValue(mixed $value, string $type): ?string
    {
        return match ($type) {
            'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
            'boolean' => $value ? '1' : '0',
            'integer' => (string) (int) $value,
            default => $value === null ? null : (string) $value,
        };
    }

    private function decodeValue(?string $value, string $type): mixed
    {
        return match ($type) {
            'json' => $value !== null && $value !== '' ? (json_decode($value, true) ?? []) : [],
            'boolean' => in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true),
            'integer' => (int) $value,
            default => $value,
        };
    }
}

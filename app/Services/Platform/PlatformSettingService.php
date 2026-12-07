<?php

namespace App\Services\Platform;

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;
use Throwable;

/**
 * Reads and writes database-backed platform settings.
 *
 * Design goals:
 *  - code defaults remain the source of truth until an operator overrides one;
 *  - every override is typed and, for secrets, encrypted at rest;
 *  - boot-time overlay means existing services keep reading config() and still
 *    become DB-driven without a refactor;
 *  - one small cached map per process, invalidated on write.
 */
class PlatformSettingService
{
    private const CACHE_KEY = 'platform-settings.map.v1';

    /** @var array<string, array{value: ?string, is_encrypted: bool}>|null */
    private ?array $map = null;

    /**
     * Code defaults captured before the first overlay, so removing an override
     * restores the original value in the same process.
     *
     * @var array<string, mixed>
     */
    private array $configDefaults = [];

    /**
     * @return array<string, array<string, mixed>>
     */
    public function definitions(): array
    {
        return (array) config('platform_settings.settings', []);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function groups(): array
    {
        return (array) config('platform_settings.groups', []);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function definition(string $key): ?array
    {
        $definitions = $this->definitions();

        return isset($definitions[$key]) && is_array($definitions[$key]) ? $definitions[$key] : null;
    }

    public function has(string $key): bool
    {
        return $this->definition($key) !== null;
    }

    /**
     * Effective value for a key: database override, then catalog default, then
     * the live config value.
     */
    public function get(string $key, mixed $fallback = null): mixed
    {
        $rows = $this->map();

        if (array_key_exists($key, $rows)) {
            return $this->castValue($key, $rows[$key]);
        }

        $definition = $this->definition($key);

        if ($definition === null) {
            return $fallback;
        }

        if (array_key_exists('default', $definition)) {
            return $definition['default'];
        }

        $configKey = $definition['config'] ?? null;

        return $configKey !== null ? config($configKey) : $fallback;
    }

    /**
     * The stored override for a key without falling back to config.
     */
    public function override(string $key): mixed
    {
        $rows = $this->map();

        return array_key_exists($key, $rows) ? $this->castValue($key, $rows[$key]) : null;
    }

    public function isOverridden(string $key): bool
    {
        return array_key_exists($key, $this->map());
    }

    /**
     * Persist an override, encrypting secret values. Passing null removes the
     * override and restores the code default.
     */
    public function set(string $key, mixed $value, ?User $actor = null): ?PlatformSetting
    {
        $definition = $this->definition($key);

        if ($definition === null) {
            throw new InvalidArgumentException('Unknown platform setting: '.$key);
        }

        if ($value === null) {
            $this->reset($key, $actor);

            return null;
        }

        $type = (string) ($definition['type'] ?? 'string');
        $encrypted = $type === 'secret';
        $old = $this->override($key);

        $stored = $this->serializeValue($type, $value);

        if ($encrypted) {
            $stored = Crypt::encryptString($stored);
        }

        $row = PlatformSetting::updateOrCreate(
            ['key' => $key],
            [
                'group' => (string) ($definition['group'] ?? 'general'),
                'type' => $type,
                'value' => $stored,
                'is_encrypted' => $encrypted,
                'description' => $definition['help'] ?? null,
                'updated_by' => $actor?->id,
            ]
        );

        $this->forgetMap();
        $this->applyToConfig();

        app(PlatformAuditService::class)->record(
            'platform.setting.updated',
            null,
            'Platform setting '.$key.' updated.',
            ['value' => $this->describeForAudit($type, $old)],
            ['value' => $this->describeForAudit($type, $value)],
            'platform_setting',
            $key,
        );

        return $row;
    }

    public function reset(string $key, ?User $actor = null): void
    {
        $definition = $this->definition($key);

        if ($definition === null) {
            throw new InvalidArgumentException('Unknown platform setting: '.$key);
        }

        $type = (string) ($definition['type'] ?? 'string');
        $old = $this->override($key);
        $deleted = PlatformSetting::where('key', $key)->delete();

        if (! $deleted) {
            return;
        }

        $this->forgetMap();
        $this->applyToConfig();

        app(PlatformAuditService::class)->record(
            'platform.setting.reset',
            null,
            'Platform setting '.$key.' reset to the code default.',
            ['value' => $this->describeForAudit($type, $old)],
            ['value' => $this->describeForAudit($type, $this->get($key))],
            'platform_setting',
            $key,
        );
    }

    /**
     * Overlay every stored override onto config(). Called once at boot and
     * again after a write so the running process is immediately consistent.
     */
    public function applyToConfig(): void
    {
        $rows = $this->map();

        foreach ($this->definitions() as $key => $definition) {
            $configKey = $definition['config'] ?? null;

            if ($configKey === null) {
                continue;
            }

            if (! array_key_exists($configKey, $this->configDefaults)) {
                $this->configDefaults[$configKey] = config($configKey);
            }

            $isSynthetic = str_starts_with($key, 'modules.') || str_starts_with($key, 'limits.');

            $default = $isSynthetic
                ? ($definition['default'] ?? (str_starts_with($key, 'modules.') ? true : null))
                : $this->configDefaults[$configKey];

            if (array_key_exists($key, $rows)) {
                config([$configKey => $this->castValue($key, $rows[$key])]);
            } else {
                // Restore the code default when an override was removed.
                config([$configKey => $default]);
            }
        }
    }

    /**
     * Whether a product module is enabled globally. Plan feature flags still
     * apply; this is the emergency platform-wide switch on top of them.
     */
    public function moduleEnabled(string $module): bool
    {
        $key = 'modules.'.$module;

        if (! $this->has($key)) {
            return true;
        }

        return (bool) $this->get($key, true);
    }

    /**
     * Optional platform-wide ceiling for a metered plan metric.
     */
    public function limitCap(string $metric): ?int
    {
        $key = match ($metric) {
            'students' => 'limits.max_students',
            'branches' => 'limits.max_branches',
            'users' => 'limits.max_users',
            'storage_mb' => 'limits.max_storage_mb',
            'sms' => 'limits.sms',
            default => null,
        };

        if ($key === null || ! $this->has($key)) {
            return null;
        }

        $value = $this->get($key);

        return $value === null || $value === '' ? null : max(0, (int) $value);
    }

    /**
     * @return array<string, array{value: ?string, is_encrypted: bool}>
     */
    private function map(): array
    {
        if ($this->map !== null) {
            return $this->map;
        }

        try {
            $this->map = Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function () {
                return PlatformSetting::query()
                    ->get(['key', 'value', 'is_encrypted'])
                    ->mapWithKeys(fn (PlatformSetting $setting) => [
                        $setting->key => [
                            'value' => $setting->value,
                            'is_encrypted' => (bool) $setting->is_encrypted,
                        ],
                    ])
                    ->all();
            });
        } catch (Throwable) {
            // Fresh install, console command before migrations, or a database
            // outage. Fall back to code defaults rather than breaking boot.
            $this->map = [];
        }

        return $this->map;
    }

    private function forgetMap(): void
    {
        $this->map = null;

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Cache store unavailable; the in-process map was still cleared.
        }
    }

    /**
     * @param  array{value: ?string, is_encrypted: bool}  $row
     */
    private function castValue(string $key, array $row): mixed
    {
        $definition = $this->definition($key);
        $type = (string) ($definition['type'] ?? 'string');
        $raw = $row['value'];

        if ($raw === null) {
            return $definition['default'] ?? null;
        }

        if (($row['is_encrypted'] ?? false) || $type === 'secret') {
            try {
                $raw = Crypt::decryptString($raw);
            } catch (Throwable) {
                return $definition['default'] ?? null;
            }
        }

        return match ($type) {
            'boolean' => (bool) ((int) $raw),
            'integer' => (int) $raw,
            'decimal' => (float) $raw,
            'json' => json_decode($raw, true),
            default => $raw,
        };
    }

    private function serializeValue(string $type, mixed $value): string
    {
        return match ($type) {
            'boolean' => $value ? '1' : '0',
            'integer' => (string) (int) $value,
            'decimal' => (string) (float) $value,
            'json' => (string) json_encode($value),
            default => (string) $value,
        };
    }

    private function describeForAudit(string $type, mixed $value): mixed
    {
        if ($type === 'secret') {
            return $value === null ? null : '[encrypted]';
        }

        return $value;
    }
}

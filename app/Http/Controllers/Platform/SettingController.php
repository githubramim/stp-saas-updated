<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Platform\PlatformSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * MS4: platform settings.
 *
 * The catalog in config/platform_settings.php defines every editable key, its
 * type and the config path it overrides. This controller only validates and
 * persists overrides; PlatformSettingService owns casting, encryption, caching
 * and audit.
 */
class SettingController extends Controller
{
    public function __construct(private readonly PlatformSettingService $settings) {}

    public function index(): View
    {
        $groups = [];

        foreach ($this->settings->groups() as $groupKey => $meta) {
            $items = [];

            foreach ($this->settings->definitions() as $key => $definition) {
                if (($definition['group'] ?? null) !== $groupKey) {
                    continue;
                }

                $type = (string) ($definition['type'] ?? 'string');
                $overridden = $this->settings->isOverridden($key);

                $items[] = [
                    'key' => $key,
                    'field' => $this->fieldName($key),
                    'type' => $type,
                    'label' => $definition['label'] ?? $key,
                    'help' => $definition['help'] ?? null,
                    'value' => $type === 'secret'
                        ? null
                        : $this->settings->get($key),
                    'has_secret' => $type === 'secret' && $overridden,
                    'overridden' => $overridden,
                ];
            }

            if ($items !== []) {
                $groups[$groupKey] = ['meta' => $meta, 'items' => $items];
            }
        }

        return view('platform.settings.index', ['groups' => $groups]);
    }

    public function update(Request $request): RedirectResponse
    {
        // A per-field Reset button lives inside the group form so operators do
        // not need a nested form. It takes precedence over the group save.
        if ($request->filled('reset_key')) {
            $key = (string) $request->input('reset_key');

            if ($this->settings->has($key)) {
                $this->settings->reset($key, $request->user());
            }

            return redirect()->route('platform.settings.index')
                ->with('success', __(':key has been reset to the code default.', ['key' => $key]));
        }

        $input = (array) $request->input('settings', []);
        $rules = [];
        $attributes = [];

        foreach ($this->settings->definitions() as $key => $definition) {
            $field = $this->fieldName($key);
            $type = (string) ($definition['type'] ?? 'string');

            $rules['settings.'.$field] = match ($type) {
                'boolean' => ['nullable', 'boolean'],
                'integer' => ['nullable', 'integer', 'min:0', 'max:100000000'],
                'decimal' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
                'json' => ['nullable', 'string'],
                'secret' => ['nullable', 'string', 'max:2000'],
                default => ['nullable', 'string', 'max:255'],
            };

            $attributes['settings.'.$field] = (string) ($definition['label'] ?? $key);
        }

        Validator::make($request->all(), $rules, [], $attributes)->validate();

        $changed = 0;
        $actor = $request->user();

        foreach ($this->settings->definitions() as $key => $definition) {
            $field = $this->fieldName($key);
            $type = (string) ($definition['type'] ?? 'string');

            if (! array_key_exists($field, $input)) {
                continue;
            }

            $raw = $input[$field];

            // A blank optional ceiling removes the platform cap.
            if (str_starts_with($key, 'limits.') && ($raw === null || $raw === '')) {
                if ($this->settings->isOverridden($key)) {
                    $this->settings->reset($key, $actor);
                    $changed++;
                }

                continue;
            }

            if ($type !== 'boolean' && ($raw === null || $raw === '')) {
                // Blank non-boolean values keep the current effective value;
                // operators use Reset to remove an override.
                continue;
            }

            $value = match ($type) {
                'boolean' => (bool) $request->boolean('settings.'.$field),
                'integer' => (int) $raw,
                'decimal' => (float) $raw,
                default => $raw,
            };

            if (! $this->settings->isOverridden($key) && $this->same($this->settings->get($key), $value, $type)) {
                continue;
            }

            $this->settings->set($key, $value, $actor);
            $changed++;
        }

        return redirect()->route('platform.settings.index')
            ->with('success', $changed === 0
                ? __('No settings were changed.')
                : __(':count platform setting(s) saved.', ['count' => $changed]));
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:120'],
        ]);

        if (! $this->settings->has($data['key'])) {
            abort(404);
        }

        $this->settings->reset($data['key'], $request->user());

        return redirect()->route('platform.settings.index')
            ->with('success', __(':key has been reset to the code default.', ['key' => $data['key']]));
    }

    private function fieldName(string $key): string
    {
        // PHP mangles dots in form array keys, so the HTML name is flattened.
        return str_replace('.', '__', $key);
    }

    private function same(mixed $current, mixed $desired, string $type): bool
    {
        return match ($type) {
            'boolean' => (bool) $current === (bool) $desired,
            'integer' => (int) $current === (int) $desired,
            'decimal' => abs((float) $current - (float) $desired) < 0.00001,
            default => (string) $current === (string) $desired,
        };
    }
}

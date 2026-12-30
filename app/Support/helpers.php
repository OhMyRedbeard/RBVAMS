<?php

use App\Models\Pilot;
use App\Modules\ModuleManager;
use App\Services\Appearance;
use App\Services\Settings;
use Illuminate\Support\Facades\Auth;

if (! function_exists('setting')) {
    /**
     * Read a setting stored in the database, with a safe fallback.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(Settings::class)->get($key, $default);
    }
}

if (! function_exists('money')) {
    /**
     * Format a fare amount for display.
     */
    function money(float|int|string|null $amount, bool $absolute = false): string
    {
        $value = (float) ($amount ?? 0);
        $sign = $value < 0 && ! $absolute ? '-' : '';

        return $sign.'$'.number_format(abs($value), 2);
    }
}

if (! function_exists('appearance')) {
    function appearance(): Appearance
    {
        return app(Appearance::class);
    }
}

if (! function_exists('appearance_color')) {
    function appearance_color(string $name): string
    {
        return appearance()->color($name);
    }
}

if (! function_exists('appearance_wording')) {
    function appearance_wording(string $key): string
    {
        return appearance()->wording($key);
    }
}

if (! function_exists('appearance_image')) {
    /**
     * Public URL for an uploaded appearance image (logo, hero image, favicon).
     */
    function appearance_image(string $image): ?string
    {
        return appearance()->imageUrl($image);
    }
}

if (! function_exists('theme_asset')) {
    /**
     * Build the public URL for a file inside the base theme's assets folder.
     */
    function theme_asset(string $path): string
    {
        $relative = ltrim(str_replace('\\', '/', trim($path)), '/');

        $file = base_path('themes/base/assets/'.$relative);

        if ($relative === '' || str_contains($relative, '..') || ! is_file($file)) {
            return '';
        }

        return route('theme.asset', ['path' => $relative]).'?v='.filemtime($file);
    }
}

if (! function_exists('weight_unit_label')) {
    /**
     * Short weight unit label: "lb" or "kg".
     */
    function weight_unit_label(?string $unit = null): string
    {
        return \App\Support\Weight::label($unit);
    }
}

if (! function_exists('weight_value')) {
    /**
     * Whole number of the stored pound weight in the display unit.
     */
    function weight_value(int|float|string|null $lbs, ?string $unit = null): int
    {
        return \App\Support\Weight::fromLbs($lbs, $unit);
    }
}

if (! function_exists('weight')) {
    /**
     * Format a stored pound weight in the given airframe unit (default pounds).
     */
    function weight(int|float|string|null $lbs, ?string $unit = null): string
    {
        if ($lbs === null || $lbs === '') {
            return '—';
        }

        return \App\Support\Weight::format($lbs, $unit);
    }
}

if (! function_exists('fare_unit_label')) {
    /**
     * Price label for a booking or PIREP fare unit snapshot.
     */
    function fare_unit_label(?string $unit): string
    {
        return match ($unit) {
            'kg' => 'per kg',
            'lbs' => 'per lb',
            '100lbs' => 'per 100 lb',
            default => 'per seat',
        };
    }
}

if (! function_exists('viewing_as_user')) {
    /**
     * True while an administrator uses the "View As User" preview mode.
     */
    function viewing_as_user(): bool
    {
        $user = Auth::guard('pilot')->user();

        return $user instanceof Pilot
            && $user->is_admin
            && session('admin.view_as_user', false) === true;
    }
}

if (! function_exists('current_pilot')) {
    /**
     * The signed-in pilot account, or null for guests and during the
     * administrator's "View As User" preview. Public pages must use this
     * helper so the preview shows exactly what a regular visitor sees.
     */
    function current_pilot(): ?Pilot
    {
        if (viewing_as_user()) {
            return null;
        }

        $user = Auth::guard('pilot')->user();

        return $user instanceof Pilot ? $user : null;
    }
}

if (! function_exists('is_admin_user')) {
    /**
     * True only for a signed-in administrator who is not in preview mode.
     */
    function is_admin_user(): bool
    {
        return current_pilot()?->is_admin === true;
    }
}

if (! function_exists('module_enabled')) {
    function module_enabled(string $slug): bool
    {
        return app(ModuleManager::class)->isEnabled($slug);
    }
}

if (! function_exists('module_public_nav')) {
    /**
     * Navigation links contributed by enabled modules, for the public navbar.
     *
     * @return array<int, array{label: string, url: string, active: string}>
     */
    function module_public_nav(): array
    {
        return app(ModuleManager::class)->publicNav();
    }
}

if (! function_exists('module_admin_nav')) {
    /**
     * Administration links contributed by enabled modules.
     *
     * @return array<int, array{label: string, url: string, active: string}>
     */
    function module_admin_nav(): array
    {
        return app(ModuleManager::class)->adminNav();
    }
}

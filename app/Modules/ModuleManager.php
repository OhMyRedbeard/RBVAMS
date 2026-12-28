<?php

namespace App\Modules;

use App\Services\Settings;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Discovers modules under /modules, resolves which ones are enabled and
 * registers their service providers.
 *
 * Every valid module provider is registered so its routes and views exist,
 * but the base module provider wraps module routes in a middleware that
 * returns 404 while the module is disabled. Enabling or disabling a module is
 * therefore immediate, including for long-running workers.
 */
class ModuleManager
{
    /** @var array<string, Module>|null */
    private ?array $modules = null;

    public function __construct(
        private readonly string $basePath,
        private readonly Settings $settings,
    ) {}

    public function modulesPath(): string
    {
        return $this->basePath.'/modules';
    }

    /**
     * @return array<string, Module>
     */
    public function all(): array
    {
        if ($this->modules !== null) {
            return $this->modules;
        }

        $modules = [];
        $manifests = glob($this->modulesPath().'/*/module.json') ?: [];
        sort($manifests);

        foreach ($manifests as $manifestPath) {
            $directory = dirname($manifestPath);
            $data = json_decode((string) file_get_contents($manifestPath), true);

            if (! is_array($data)) {
                $slug = Str::slug(basename($directory)) ?: basename($directory);
                $modules[$slug] = $this->invalid($slug, basename($directory), $directory, 'module.json is not valid JSON.');

                continue;
            }

            $slug = trim((string) ($data['slug'] ?? ''));

            if (! preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug)) {
                $fallback = Str::slug(basename($directory)) ?: basename($directory);
                $modules['invalid-'.$fallback] = $this->invalid(
                    'invalid-'.$fallback,
                    trim((string) ($data['name'] ?? basename($directory))),
                    $directory,
                    'The module slug must use lowercase letters, numbers and hyphens.',
                );

                continue;
            }

            $provider = isset($data['provider']) && is_string($data['provider']) && trim($data['provider']) !== ''
                ? ltrim(trim($data['provider']), '\\')
                : null;

            $module = new Module(
                slug: $slug,
                name: trim((string) ($data['name'] ?? $slug)),
                description: trim((string) ($data['description'] ?? '')),
                version: trim((string) ($data['version'] ?? '1.0.0')),
                author: trim((string) ($data['author'] ?? 'Unknown')),
                icon: $this->icon($data['icon'] ?? null),
                provider: $provider,
                builtIn: (bool) ($data['built_in'] ?? false),
                enabledByDefault: (bool) ($data['enabled_by_default'] ?? false),
                order: (int) ($data['order'] ?? 100),
                path: $directory,
                publicNav: $this->navItems($data['public_nav'] ?? []),
                adminNav: $this->navItems($data['admin_nav'] ?? []),
            );

            if ($provider === null) {
                $module = $module->withError('module.json does not name a service provider.');
            } elseif (! class_exists($provider)) {
                $module = $module->withError('The service provider “'.$provider.'” was not found. Run “composer dump-autoload” after adding a module.');
            } elseif (! is_subclass_of($provider, AbstractModuleServiceProvider::class)) {
                $module = $module->withError('The service provider must extend '.AbstractModuleServiceProvider::class.'.');
            }

            if (isset($modules[$slug])) {
                // Keep the first module registered under the slug and list the
                // duplicate separately as invalid so the first stays usable.
                $duplicateSlug = Str::slug(basename($directory)) ?: 'duplicate';
                $key = 'invalid-'.$duplicateSlug;
                $suffix = 2;

                while (isset($modules[$key])) {
                    $key = 'invalid-'.$duplicateSlug.'-'.$suffix;
                    $suffix++;
                }

                $modules[$key] = $module->withError('Another module already uses the slug “'.$slug.'”.');

                continue;
            }

            $modules[$slug] = $module;
        }

        uasort($modules, function (Module $a, Module $b): int {
            return [$b->builtIn, $a->order, $a->name] <=> [$a->builtIn, $b->order, $b->name];
        });

        return $this->modules = $modules;
    }

    public function find(string $slug): ?Module
    {
        return $this->all()[$slug] ?? null;
    }

    /**
     * Enabled module slugs. When nothing has been saved yet, each manifest's
     * enabled_by_default flag decides (true for the built-in pilot modules).
     *
     * @return array<int, string>
     */
    public function enabledSlugs(): array
    {
        $defaults = [];

        foreach ($this->all() as $slug => $module) {
            if ($module->valid && $module->enabledByDefault) {
                $defaults[] = $slug;
            }
        }

        $raw = $this->settings->get('modules.enabled');

        if ($raw === null) {
            return $defaults;
        }

        $decoded = json_decode((string) $raw, true);

        if (! is_array($decoded)) {
            return $defaults;
        }

        return array_values(array_intersect(array_map('strval', $decoded), array_keys($this->all())));
    }

    public function isEnabled(string $slug): bool
    {
        $module = $this->find($slug);

        if ($module === null || ! $module->valid) {
            return false;
        }

        return in_array($slug, $this->enabledSlugs(), true);
    }

    /**
     * @return array<int, Module>
     */
    public function enabled(): array
    {
        return array_values(array_filter($this->all(), fn (Module $module): bool => $this->isEnabled($module->slug)));
    }

    /**
     * Enable a module. Custom modules that carry database migrations have
     * those migrations run first; if they fail the module stays disabled.
     */
    public function enable(string $slug): void
    {
        $module = $this->find($slug);

        if ($module === null) {
            throw new InvalidArgumentException('That module was not found.');
        }

        if (! $module->valid) {
            throw new InvalidArgumentException($module->name.' cannot be enabled: '.$module->error);
        }

        if ($this->isEnabled($slug)) {
            return;
        }

        $this->runMigrations($module);
        $this->setEnabled($slug, true);
    }

    public function disable(string $slug): void
    {
        $module = $this->find($slug);

        if ($module === null) {
            throw new InvalidArgumentException('That module was not found.');
        }

        $this->setEnabled($slug, false);
    }

    /**
     * Persist the enabled state of one module.
     */
    public function setEnabled(string $slug, bool $enabled): void
    {
        $slugs = $this->enabledSlugs();

        if ($enabled && ! in_array($slug, $slugs, true)) {
            $slugs[] = $slug;
        }

        if (! $enabled) {
            $slugs = array_values(array_diff($slugs, [$slug]));
        }

        $this->settings->set('modules.enabled', json_encode(array_values($slugs)));
    }

    /**
     * Register the service provider of every valid module. Routes stay dormant
     * until the module is enabled because the base provider gates them.
     */
    public function registerProviders(Application $app): void
    {
        foreach ($this->all() as $module) {
            if (! $module->valid || $module->provider === null) {
                continue;
            }

            try {
                $app->register($module->provider);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        // Routes are named fluently, so a provider registered after the app has
        // booted (for example from a test or a long-running process) needs the
        // route name lookup tables refreshed before route('module.route') works.
        if ($app->isBooted() && $app->bound('router')) {
            $routes = $app->make('router')->getRoutes();
            $routes->refreshNameLookups();
            $routes->refreshActionLookups();
        }
    }

    /**
     * @return array<int, array{label: string, url: string, active: string}>
     */
    public function publicNav(): array
    {
        return $this->nav('publicNav');
    }

    /**
     * @return array<int, array{label: string, url: string, active: string, icon: string}>
     */
    public function adminNav(): array
    {
        return $this->nav('adminNav');
    }

    /**
     * @return array<int, array{label: string, url: string, active: string}>
     */
    private function nav(string $property): array
    {
        $items = [];

        foreach ($this->all() as $module) {
            if (! $this->isEnabled($module->slug)) {
                continue;
            }

            foreach ($module->{$property} as $item) {
                $routeName = $item['route'] ?? null;

                if (! is_string($routeName) || $routeName === '' || ! Route::has($routeName)) {
                    continue;
                }

                $items[] = [
                    'label' => $item['label'],
                    'url' => route($routeName),
                    'active' => $item['active'] ?? $routeName,
                    'icon' => $module->icon,
                ];
            }
        }

        return $items;
    }

    private function runMigrations(Module $module): void
    {
        $migrationsPath = $module->path.'/database/migrations';

        if (! is_dir($migrationsPath)) {
            return;
        }

        $exitCode = Artisan::call('migrate', [
            '--path' => $migrationsPath,
            '--realpath' => true,
            '--force' => true,
        ]);

        if ($exitCode !== 0) {
            $output = trim((string) preg_replace('/\e\[[0-9;]*m/', '', strip_tags(Artisan::output())));

            throw new RuntimeException(
                'Database migration for '.$module->name.' failed: '.($output !== '' ? Str::limit($output, 500) : 'Unknown error.')
            );
        }
    }

    private function invalid(string $slug, string $name, string $directory, string $error): Module
    {
        return new Module(
            slug: $slug,
            name: $name,
            description: '',
            version: '—',
            author: '—',
            icon: 'bi-puzzle-fill',
            provider: null,
            builtIn: false,
            enabledByDefault: false,
            order: 999,
            path: $directory,
            valid: false,
            error: $error,
        );
    }

    private function icon(mixed $value): string
    {
        $icon = is_string($value) ? trim($value) : '';

        return preg_match('/^bi-[a-z0-9-]+$/', $icon) ? $icon : 'bi-puzzle-fill';
    }

    /**
     * @return array<int, array{label: string, route: string, active?: string}>
     */
    private function navItems(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $nav = [];

        foreach ($items as $item) {
            if (! is_array($item) || ! isset($item['label'], $item['route'])) {
                continue;
            }

            $entry = [
                'label' => trim((string) $item['label']),
                'route' => trim((string) $item['route']),
            ];

            if (isset($item['active']) && is_string($item['active']) && trim($item['active']) !== '') {
                $entry['active'] = trim($item['active']);
            }

            if ($entry['label'] !== '' && $entry['route'] !== '') {
                $nav[] = $entry;
            }
        }

        return $nav;
    }
}

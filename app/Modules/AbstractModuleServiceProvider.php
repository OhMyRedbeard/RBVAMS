<?php

namespace App\Modules;

use App\Http\Middleware\EnsureModuleEnabled;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Base service provider for built-in and custom modules.
 *
 * A module lives in modules/<Name>/ with:
 *   module.json                  manifest (name, slug, provider, navigation…)
 *   <Name>ServiceProvider.php    extends this class and returns its slug
 *   routes/web.php               optional routes (auto-wrapped in web + module gate)
 *   resources/views/             optional views, namespace = module slug
 *   database/migrations/         optional migrations, run when the module is enabled
 */
abstract class AbstractModuleServiceProvider extends ServiceProvider
{
    /**
     * The module slug, exactly as written in module.json.
     */
    abstract protected function slug(): string;

    public function boot(): void
    {
        $slug = $this->slug();
        $root = $this->moduleRoot();

        // Let every module publish its own admin/permission middleware or bindings.
        $this->registerModule();

        if (is_dir($root.'/resources/views')) {
            $this->loadViewsFrom($root.'/resources/views', $slug);
        }

        if (is_file($root.'/routes/web.php')) {
            Route::middleware(['web', EnsureModuleEnabled::class.':'.$slug])
                ->group($root.'/routes/web.php');
        }

        $migrations = $root.'/database/migrations';

        if (is_dir($migrations) && $this->app->make(ModuleManager::class)->isEnabled($slug)) {
            $this->loadMigrationsFrom($migrations);
        }
    }

    /**
     * Override to register bindings or extra providers for the module.
     */
    protected function registerModule(): void
    {
        //
    }

    protected function moduleRoot(): string
    {
        return dirname((new \ReflectionClass($this))->getFileName());
    }

    protected function modulePath(string $relative = ''): string
    {
        return $this->moduleRoot().($relative !== '' ? '/'.ltrim($relative, '/') : '');
    }
}

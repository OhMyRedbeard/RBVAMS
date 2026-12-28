<?php

namespace App\Providers;

use App\Modules\ModuleManager;
use App\Services\Appearance;
use App\Services\Settings;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Appearance::class, fn ($app) => new Appearance($app->make(Settings::class)));

        $this->app->singleton(ModuleManager::class, fn ($app) => new ModuleManager(
            basePath: $app->basePath(),
            settings: $app->make(Settings::class),
        ));

        // Providers register their routes behind an enabled-module gate. This
        // happens in register() so Laravel boots every provider in this cycle.
        $this->app->make(ModuleManager::class)->registerProviders($this->app);
    }
}

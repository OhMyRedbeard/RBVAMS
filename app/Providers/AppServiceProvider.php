<?php

namespace App\Providers;

use App\Models\Pirep;
use App\Services\Finance;
use App\Services\Installation;
use App\Services\Settings;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->singleton(Finance::class);
        $this->app->singleton(Installation::class, fn () => new Installation(base_path()));
    }

    public function boot(): void
    {
        // Use the site address saved by the installer for every generated link
        // and asset URL. Before installation, keep the current request host so
        // the installer's own links never point at the default localhost URL in
        // an automatically created .env file.
        if ($this->app->make(Installation::class)->isInstalled()) {
            $rootUrl = rtrim((string) config('app.url'), '/');

            if ($rootUrl !== '' && filter_var($rootUrl, FILTER_VALIDATE_URL)) {
                URL::forceRootUrl($rootUrl);

                if (str_starts_with(strtolower($rootUrl), 'https://')) {
                    URL::forceScheme('https');
                }
            }
        }

        Paginator::useBootstrapFive();

        // Admin screens keep their own fixed layout, separate from the public base theme.
        $this->loadViewsFrom(resource_path('views/admin'), 'admin');

        // One base theme. Themes/base/views is searched before resources/views,
        // so its layouts, pages, partials and error pages win for public routes.
        $themeViews = base_path('themes/base/views');

        if (is_dir($themeViews)) {
            View::getFinder()->prependLocation($themeViews);
            View::addNamespace('theme', $themeViews);
        }

        View::composer('admin::layouts.app', function ($view): void {
            $pending = 0;

            try {
                if ($this->app->make(Installation::class)->isInstalled()) {
                    $pending = Pirep::query()->where('status', Pirep::STATUS_PENDING)->count();
                }
            } catch (\Throwable) {
                // The database may be unavailable while installing.
            }

            $view->with('adminPendingCount', $pending);
        });
    }
}

# RBVAMS modules

RBVAMS is pilot-focused: the core stays small and pilot features live in modules. Administrators turn modules on and off from **Admin → Modules**. Four modules ship built in — Tours (`tours`), Events (`events`), Destination of the Month (`destinations`) and Awards (`awards`) — and you can add your own in the same way.

## How modules work

- Every module is a folder in `modules/<StudlyName>/`.
- `ModuleManager` scans `modules/*/module.json` on each request, validates every manifest and registers the service provider of every valid module.
- Module routes are always registered, but the base provider wraps them in the `web` group and the `EnsureModuleEnabled:<slug>` middleware. When a module is disabled, its public and admin routes return 404 and its navigation entries are hidden. Enabling or disabling takes effect immediately — no cache clear or deploy step is needed.
- The enabled state is stored as a JSON array of slugs in the `modules.enabled` setting. When that setting is empty or missing, each manifest's `enabled_by_default` flag decides; the built-in modules default to `true`, custom modules default to `false`.

## Folder structure

```
modules/MyModule/
  module.json                     manifest (required)
  MyModuleServiceProvider.php     provider (required)
  routes/web.php                  routes (optional)
  resources/views/                Blade views (optional), namespace = slug
  database/migrations/            migrations (optional), run when the module is enabled
  Models/  Http/Controllers/  Services/  ...   your own PHP classes
```

Namespaces map **directly** to the module folder through Composer's PSR-4 rule `"Modules\\": "modules/"`. There is no extra `src/` level:

- `modules/MyModule/MyModuleServiceProvider.php` → `Modules\MyModule\MyModuleServiceProvider`
- `modules/MyModule/Models/Thing.php` → `Modules\MyModule\Models\Thing`
- `modules/MyModule/Http/Controllers/ThingController.php` → `Modules\MyModule\Http\Controllers\ThingController`

After adding a module, run `composer dump-autoload` so Composer can find its classes, then enable it in **Admin → Modules**. If the provider class cannot be found, the module card shows the error and the Enable button stays off.

## Manifest: `module.json`

```json
{
    "name": "My Module",
    "slug": "my-module",
    "description": "What the module does for pilots.",
    "version": "1.0.0",
    "author": "Your name",
    "icon": "bi-stars",
    "provider": "Modules\\MyModule\\MyModuleServiceProvider",
    "built_in": false,
    "enabled_by_default": false,
    "order": 50,
    "public_nav": [
        { "label": "My Module", "route": "my-module.index", "active": "my-module.*" }
    ],
    "admin_nav": [
        { "label": "My Module admin", "route": "admin.my-module.index", "active": "admin.my-module.*" }
    ]
}
```

| Key | Required | Notes |
| --- | --- | --- |
| `name` | yes | Shown in Admin → Modules. |
| `slug` | yes | Lowercase letters, numbers and hyphens. Used as the view namespace, middleware gate and setting value. |
| `description`, `version`, `author` | no | Shown on the module card. |
| `icon` | no | Bootstrap Icons class such as `bi-calendar-event`; must match `bi-[a-z0-9-]+`, otherwise `bi-puzzle-fill` is used. |
| `provider` | yes | Fully qualified class name of the service provider. Must extend `App\Modules\AbstractModuleServiceProvider`. |
| `built_in` | no | `true` for modules that ship with RBVAMS. Custom modules should use `false`. |
| `enabled_by_default` | no | Only applies before `modules.enabled` has been saved. Leave `false` for custom modules. |
| `order` | no | Lower numbers appear first within the built-in and custom groups. |
| `public_nav` | no | Links added to the public navbar while the module is enabled. Each item needs `label` and `route` (a named route); `active` is an optional route pattern. |
| `admin_nav` | no | Links added to the admin sidebar while the module is enabled. Same fields. |

Navigation items are skipped when their named route does not exist, so a broken route never breaks the layout. Invalid JSON, a bad slug, a duplicate slug, a missing provider or a provider that does not extend the base class mark the module invalid with a visible error.

## Service provider

Extend `App\Modules\AbstractModuleServiceProvider` and return the module slug from `slug()`:

```php
<?php

namespace Modules\MyModule;

use App\Modules\AbstractModuleServiceProvider;

class MyModuleServiceProvider extends AbstractModuleServiceProvider
{
    protected function slug(): string
    {
        return 'my-module';
    }

    protected function registerModule(): void
    {
        // Optional: bindings, extra middleware, etc.
    }
}
```

The base provider's `boot()` does three things for you:

1. **Views** — if `resources/views/` exists, it is loaded under the namespace equal to the slug. Use `view('my-module::index')`.
2. **Routes** — if `routes/web.php` exists, it is loaded inside the `web` middleware group plus `EnsureModuleEnabled:my-module`. Routes return 404 while the module is disabled.
3. **Migrations** — if `database/migrations/` exists and the module is enabled, the migrations are registered with Laravel. Custom module migrations are also run explicitly when the module is enabled.

## Routes

The base provider adds only `web` and the module gate. It does **not** add an admin prefix or `admin.` name prefix, so declare those yourself.

```php
<?php

use Illuminate\Support\Facades\Route;
use Modules\MyModule\Http\Controllers\MyModuleController;
use Modules\MyModule\Http\Controllers\Admin\MyModuleAdminController;

Route::get('/my-module', [MyModuleController::class, 'index'])->name('my-module.index');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('my-module', [MyModuleAdminController::class, 'index'])->name('my-module.index');
    Route::get('my-module/{id}/edit', [MyModuleAdminController::class, 'edit'])->name('my-module.edit');
});
```

Inside the admin group, name routes **without** the `admin.` prefix (`->name('my-module.index')`); the group adds it, so the final names are `admin.my-module.index` and `admin.my-module.edit`. These are the same names you put in `admin_nav` and `public_nav`.

Use `['auth', 'admin']` for admin routes. `auth` requires a signed-in account and the `admin` middleware returns 403 unless that account has administrator access (`pilots.is_admin`). Administrators and pilots share one account table and one guard, so the same login books flights on the public site. Public pilot-only routes use `auth:pilot` (as the core routes do) so the View As User preview can redirect visitors to the pilot sign-in page. Guard any custom write actions with validation and authorization just like core controllers.

## Migrations and data

Put migration files in `database/migrations/`. When an administrator enables the module, RBVAMS runs:

```bash
php artisan migrate --path=<module>/database/migrations --realpath --force
```

If the migration fails, the module stays disabled and the error is shown in Admin → Modules. Disabling a module never drops its tables, so pilot data such as RSVPs or progress is kept if the module is enabled again. Re-enabling runs the migration command again; already-run migrations are skipped.

Keep table names specific to your module (for example `mymodule_things`) to avoid clashes with core tables.

## Minimal example

`modules/MyModule/module.json`:

```json
{
    "name": "My Module",
    "slug": "my-module",
    "description": "A tiny example module.",
    "version": "1.0.0",
    "author": "You",
    "icon": "bi-stars",
    "provider": "Modules\\MyModule\\MyModuleServiceProvider",
    "built_in": false,
    "enabled_by_default": false,
    "order": 50,
    "public_nav": [
        { "label": "My Module", "route": "my-module.index", "active": "my-module.*" }
    ],
    "admin_nav": [
        { "label": "My Module admin", "route": "admin.my-module.index", "active": "admin.my-module.*" }
    ]
}
```

`modules/MyModule/MyModuleServiceProvider.php`:

```php
<?php

namespace Modules\MyModule;

use App\Modules\AbstractModuleServiceProvider;

class MyModuleServiceProvider extends AbstractModuleServiceProvider
{
    protected function slug(): string
    {
        return 'my-module';
    }
}
```

`modules/MyModule/routes/web.php`:

```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/my-module', fn () => view('my-module::index'))->name('my-module.index');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('my-module', fn () => 'Admin page for My Module')->name('my-module.index');
});
```

`modules/MyModule/resources/views/index.blade.php`:

```blade
@extends('layouts.app')

@section('title', 'My Module')

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Pilot tools</p>
            <h1 class="rb-page-title">My Module</h1>
            <p class="rb-page-lead">A short introduction to this page.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            <div class="rb-card">
                <p class="mb-0">Hello from My Module.</p>
            </div>
        </div>
    </section>
@endsection
```

Then run `composer dump-autoload` and enable **My Module** in **Admin → Modules**.

## Built-in modules as references

Read the built-in modules for complete working examples:

- `modules/Tours/` — ordered legs, `TourProgress` service that matches approved PIREPs to legs, admin CRUD with a leg repeater.
- `modules/Events/` — upcoming/past events with an optional route and aircraft, RSVP linked to the signed-in pilot account, draft visibility.
- `modules/Awards/` — criteria-based awards (flights, hours, distance) calculated from `PilotService` records.
- `modules/Destinations/` — Destination of the Month: admin CRUD for one destination per calendar month, a `DestinationProgress` service that matches approved landings inside each month, and annual awards for completing every destination in a calendar year.

Built-in module tables (`events`, `event_rsvps`, `tours`, `tour_legs`, `awards`) live in the core migration `database/migrations/2026_01_01_000010_create_module_tables.php`, and `destination_months` lives in `database/migrations/2026_01_01_000013_create_destination_months_table.php`. They exist even while the modules are disabled.

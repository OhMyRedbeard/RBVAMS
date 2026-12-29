<?php

namespace Tests\Feature;

use App\Modules\ModuleManager;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_built_in_modules_are_enabled_by_default_and_expose_navigation(): void
    {
        $manager = app(ModuleManager::class);

        $this->assertSame(['tours', 'events', 'destinations', 'awards'], array_keys($manager->all()));
        $this->assertTrue($manager->isEnabled('tours'));
        $this->assertTrue($manager->isEnabled('events'));
        $this->assertTrue($manager->isEnabled('destinations'));
        $this->assertTrue($manager->isEnabled('awards'));
        $this->assertFalse($manager->isEnabled('does-not-exist'));

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee(route('tours.index'), false);
        $home->assertSee(route('events.index'), false);
        $home->assertSee(route('destinations.index'), false);
        $home->assertSee(route('awards.index'), false);
    }

    public function test_module_admin_routes_require_authentication(): void
    {
        foreach (['/admin/tours', '/admin/events', '/admin/destinations', '/admin/awards', '/admin/modules'] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }

        $this->post(route('admin.modules.disable', 'tours'))->assertRedirect(route('admin.login'));
        $this->assertTrue(app(ModuleManager::class)->isEnabled('tours'));
    }

    public function test_admin_can_disable_and_reenable_a_built_in_module(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.modules.disable', 'tours'))
            ->assertRedirect(route('admin.modules.index'))
            ->assertSessionHas('success');

        $manager = app(ModuleManager::class);
        $this->assertFalse($manager->isEnabled('tours'));
        $this->assertTrue($manager->isEnabled('events'));
        $this->assertSame(['events', 'destinations', 'awards'], json_decode((string) app(Settings::class)->get('modules.enabled'), true));

        // Public page, admin page and navigation links are all gated.
        $this->get('/tours')->assertNotFound();
        $this->actingAs($admin)->get('/admin/tours')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee(route('tours.index'), false);
        $this->actingAs($admin)->get(route('admin.modules.index'))->assertOk()->assertSee('Tours')->assertSee('Enable module');

        $this->actingAs($admin)
            ->post(route('admin.modules.enable', 'tours'))
            ->assertRedirect(route('admin.modules.index'))
            ->assertSessionHas('success');

        $this->assertTrue($manager->isEnabled('tours'));
        $this->get('/tours')->assertOk();
        $this->get('/')->assertOk()->assertSee(route('tours.index'), false);
        $this->actingAs($admin)->get(route('admin.tours.index'))->assertOk();
    }

    public function test_disabling_every_pilot_module_leaves_the_core_and_pilot_roster_working(): void
    {
        $admin = $this->admin();

        foreach (['tours', 'events', 'destinations', 'awards'] as $slug) {
            $this->actingAs($admin)->post(route('admin.modules.disable', $slug))->assertSessionHas('success');
        }

        $this->get('/events')->assertNotFound();
        $this->get('/tours')->assertNotFound();
        $this->get('/destinations')->assertNotFound();
        $this->get('/awards')->assertNotFound();
        $this->actingAs($admin)->get('/admin/events')->assertNotFound();
        $this->actingAs($admin)->get('/admin/destinations')->assertNotFound();
        $this->actingAs($admin)->get('/admin/awards')->assertNotFound();

        $this->get('/')->assertOk()->assertDontSee(route('events.index'), false);
        $this->get('/')->assertOk()->assertDontSee(route('destinations.index'), false);
        $this->get('/pilots')->assertOk()->assertSee('Pilot roster');
        $this->get('/schedules')->assertOk();

        // Guests must sign in before booking.
        $this->logout();
        $this->get('/book')->assertRedirect(route('pilot.login'));

        // Unknown module slugs are handled gracefully.
        $this->actingAs($admin)
            ->post(route('admin.modules.enable', 'not-a-module'))
            ->assertRedirect(route('admin.modules.index'))
            ->assertSessionHas('error');
    }

    public function test_custom_module_is_discovered_gated_and_runs_its_migrations_when_enabled(): void
    {
        $base = storage_path('framework/testing/custom-modules-'.bin2hex(random_bytes(4)));
        $directory = $base.'/modules/TestWidgets';

        try {
            File::ensureDirectoryExists($directory.'/database/migrations');
            File::ensureDirectoryExists($directory.'/routes');

            File::put($directory.'/module.json', json_encode([
                'name' => 'Test Widgets',
                'slug' => 'test-widgets',
                'description' => 'Temporary custom module for the test suite.',
                'version' => '1.2.3',
                'author' => 'Tests',
                'icon' => 'bi-stars',
                'provider' => 'Modules\\TestWidgets\\TestWidgetsServiceProvider',
                'built_in' => false,
                'enabled_by_default' => false,
                'order' => 50,
                'public_nav' => [
                    ['label' => 'Widgets', 'route' => 'test-widgets.index', 'active' => 'test-widgets.*'],
                ],
                'admin_nav' => [
                    ['label' => 'Widgets admin', 'route' => 'admin.test-widgets.index', 'active' => 'admin.test-widgets.*'],
                ],
            ], JSON_PRETTY_PRINT));

            File::put($directory.'/TestWidgetsServiceProvider.php', <<<'PHP'
<?php

namespace Modules\TestWidgets;

use App\Modules\AbstractModuleServiceProvider;

class TestWidgetsServiceProvider extends AbstractModuleServiceProvider
{
    protected function slug(): string
    {
        return 'test-widgets';
    }
}
PHP);

            File::put($directory.'/routes/web.php', <<<'PHP'
<?php

use Illuminate\Support\Facades\Route;

Route::get('/test-widgets', fn () => 'widgets-ok')->name('test-widgets.index');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('test-widgets', fn () => 'widgets-admin-ok')->name('test-widgets.index');
});
PHP);

            File::put($directory.'/database/migrations/2026_12_28_000002_create_test_widgets_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_widgets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        DB::table('test_widgets')->insert(['name' => 'Sprocket']);
    }

    public function down(): void
    {
        Schema::dropIfExists('test_widgets');
    }
};
PHP);

            require_once $directory.'/TestWidgetsServiceProvider.php';

            $manager = new ModuleManager($base, app(Settings::class));
            $this->app->instance(ModuleManager::class, $manager);

            $module = $manager->find('test-widgets');
            $this->assertNotNull($module);
            $this->assertTrue($module->valid, (string) $module->error);
            $this->assertFalse($module->builtIn);

            $manager->registerProviders($this->app);

            $this->assertTrue(Route::has('test-widgets.index'));
            $this->assertTrue(Route::has('admin.test-widgets.index'));
            $this->assertFalse($manager->isEnabled('test-widgets'));
            $this->assertFalse(Schema::hasTable('test_widgets'));

            // The route exists but the module gate hides it until enabled.
            $this->get('/test-widgets')->assertNotFound();

            $admin = $this->admin();

            $this->actingAs($admin)
                ->get(route('admin.modules.index'))
                ->assertOk()
                ->assertSee('Test Widgets')
                ->assertSee('Custom');

            $this->actingAs($admin)
                ->post(route('admin.modules.enable', 'test-widgets'))
                ->assertRedirect(route('admin.modules.index'))
                ->assertSessionHas('success');

            $this->assertTrue($manager->isEnabled('test-widgets'));
            $this->assertTrue(Schema::hasTable('test_widgets'));
            $this->assertDatabaseHas('test_widgets', ['name' => 'Sprocket']);

            $this->get('/test-widgets')->assertOk()->assertSee('widgets-ok');
            $this->actingAs($admin)->get('/admin/test-widgets')->assertOk()->assertSee('widgets-admin-ok');
            $this->get('/')->assertOk()->assertSee(route('test-widgets.index'), false);

            // Disabling hides routes and menus again without dropping data.
            $this->actingAs($admin)
                ->post(route('admin.modules.disable', 'test-widgets'))
                ->assertSessionHas('success');

            $this->get('/test-widgets')->assertNotFound();
            $this->actingAs($admin)->get('/admin/test-widgets')->assertNotFound();
            $this->get('/')->assertOk()->assertDontSee(route('test-widgets.index'), false);
            $this->assertTrue(Schema::hasTable('test_widgets'));
            $this->assertDatabaseHas('test_widgets', ['name' => 'Sprocket']);

            // Re-enabling runs the migration command again without failing.
            $this->actingAs($admin)
                ->post(route('admin.modules.enable', 'test-widgets'))
                ->assertSessionHas('success');

            $this->get('/test-widgets')->assertOk()->assertSee('widgets-ok');
        } finally {
            File::deleteDirectory($base);
        }
    }

    public function test_failing_custom_module_migration_keeps_the_module_disabled(): void
    {
        $base = storage_path('framework/testing/custom-modules-'.bin2hex(random_bytes(4)));
        $directory = $base.'/modules/BrokenMigrator';

        try {
            File::ensureDirectoryExists($directory.'/database/migrations');

            File::put($directory.'/module.json', json_encode([
                'name' => 'Broken Migrator',
                'slug' => 'broken-migrator',
                'provider' => 'Modules\\BrokenMigrator\\BrokenMigratorServiceProvider',
                'built_in' => false,
            ]));

            File::put($directory.'/BrokenMigratorServiceProvider.php', <<<'PHP'
<?php

namespace Modules\BrokenMigrator;

use App\Modules\AbstractModuleServiceProvider;

class BrokenMigratorServiceProvider extends AbstractModuleServiceProvider
{
    protected function slug(): string
    {
        return 'broken-migrator';
    }
}
PHP);

            File::put($directory.'/database/migrations/2026_12_28_000003_create_broken_migrator_things_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        throw new \RuntimeException('Migration exploded on purpose.');
    }

    public function down(): void
    {
        Schema::dropIfExists('broken_migrator_things');
    }
};
PHP);

            require_once $directory.'/BrokenMigratorServiceProvider.php';

            $manager = new ModuleManager($base, app(Settings::class));
            $this->app->instance(ModuleManager::class, $manager);
            $module = $manager->find('broken-migrator');
            $this->assertNotNull($module);
            $this->assertTrue($module->valid, (string) $module->error);
            $manager->registerProviders($this->app);

            $this->actingAs($this->admin())
                ->post(route('admin.modules.enable', 'broken-migrator'))
                ->assertRedirect(route('admin.modules.index'))
                ->assertSessionHas('error');

            $this->assertFalse($manager->isEnabled('broken-migrator'));
            $this->assertFalse(Schema::hasTable('broken_migrator_things'));
            $this->assertDatabaseMissing('settings', ['key' => 'modules.enabled']);
        } finally {
            File::deleteDirectory($base);
        }
    }

    public function test_invalid_custom_module_is_reported_and_cannot_be_enabled(): void
    {
        $base = storage_path('framework/testing/custom-modules-'.bin2hex(random_bytes(4)));
        $directory = $base.'/modules/BrokenModule';

        try {
            File::ensureDirectoryExists($directory);
            File::put($directory.'/module.json', json_encode([
                'name' => 'Broken Module',
                'slug' => 'broken-module',
                'provider' => 'Modules\\BrokenModule\\MissingProvider',
                'built_in' => false,
            ]));

            $manager = new ModuleManager($base, app(Settings::class));
            $this->app->instance(ModuleManager::class, $manager);

            $module = $manager->find('broken-module');
            $this->assertNotNull($module);
            $this->assertFalse($module->valid);
            $this->assertStringContainsString('was not found', (string) $module->error);

            $admin = $this->admin();
            $this->actingAs($admin)->get(route('admin.modules.index'))->assertOk()->assertSee('Broken Module')->assertSee('Needs attention');

            $this->actingAs($admin)
                ->post(route('admin.modules.enable', 'broken-module'))
                ->assertRedirect(route('admin.modules.index'))
                ->assertSessionHas('error');

            $this->assertFalse($manager->isEnabled('broken-module'));

            // A second folder using the same slug is flagged, but it must not
            // replace the first module entry for that slug.
            $duplicate = $base.'/modules/ZzzDuplicate';
            File::ensureDirectoryExists($duplicate);
            File::put($duplicate.'/module.json', json_encode([
                'name' => 'Duplicate Slug Module',
                'slug' => 'broken-module',
                'provider' => 'Modules\\ZzzDuplicate\\MissingProvider',
                'built_in' => false,
            ]));

            $all = (new ModuleManager($base, app(Settings::class)))->all();
            $this->assertArrayHasKey('broken-module', $all);
            $this->assertArrayHasKey('invalid-zzzduplicate', $all);
            $this->assertStringContainsString('was not found', (string) $all['broken-module']->error);
            $this->assertFalse($all['invalid-zzzduplicate']->valid);
            $this->assertStringContainsString('already uses the slug', (string) $all['invalid-zzzduplicate']->error);
        } finally {
            File::deleteDirectory($base);
        }
    }
}

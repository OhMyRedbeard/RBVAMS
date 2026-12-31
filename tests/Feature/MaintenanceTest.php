<?php

namespace Tests\Feature;

use App\Services\Maintenance;
use App\Services\Settings;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_settings_page_shows_maintenance_buttons(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Maintenance')
            ->assertSee('Run database migrations')
            ->assertSee('Clear caches')
            ->assertSee(route('admin.maintenance.migrate'), false)
            ->assertSee(route('admin.maintenance.clear-caches'), false);
    }

    public function test_admin_can_run_migrations_and_clear_caches_from_the_panel(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.maintenance.migrate'))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success', 'Database is up to date. No migrations were run.');

        $this->actingAs($admin)
            ->post(route('admin.maintenance.clear-caches'))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success', 'Application caches cleared.');
    }

    public function test_admin_can_run_a_pending_migration_from_the_panel(): void
    {
        $admin = $this->admin();
        $name = '2099_12_31_000000_maintenance_button_probe';
        $path = database_path('migrations/'.$name.'.php');

        file_put_contents($path, <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_button_probe', function (Blueprint $table) {
            $table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_button_probe');
    }
};
PHP);

        try {
            $this->actingAs($admin)
                ->post(route('admin.maintenance.migrate'))
                ->assertRedirect(route('admin.settings.edit'))
                ->assertSessionHas('success', 'Database migrations completed. 1 migration was run.');

            $this->assertTrue(Schema::hasTable('maintenance_button_probe'));
            $this->assertDatabaseHas('migrations', ['migration' => $name]);
        } finally {
            @unlink($path);
            Schema::dropIfExists('maintenance_button_probe');
        }
    }

    public function test_maintenance_actions_require_an_administrator(): void
    {
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');

        $this->post(route('admin.maintenance.migrate'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.maintenance.clear-caches'))->assertRedirect(route('admin.login'));

        $this->actingAsPilot($pilot)->post(route('admin.maintenance.migrate'))->assertForbidden();
        $this->actingAsPilot($pilot)->post(route('admin.maintenance.clear-caches'))->assertForbidden();
    }

    public function test_maintenance_actions_report_failures(): void
    {
        $admin = $this->admin();

        $this->app->instance(Maintenance::class, new class(app(Settings::class), app(Migrator::class)) extends Maintenance
        {
            public function runMigrations(): string
            {
                throw new RuntimeException('Database migration failed: database is unavailable.');
            }

            public function clearCaches(): string
            {
                throw new RuntimeException('Cache clear failed: storage is not writable.');
            }
        });

        $this->actingAs($admin)
            ->post(route('admin.maintenance.migrate'))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('error', 'Database migration failed: database is unavailable.');

        $this->actingAs($admin)
            ->post(route('admin.maintenance.clear-caches'))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('error', 'Cache clear failed: storage is not writable.');
    }
}

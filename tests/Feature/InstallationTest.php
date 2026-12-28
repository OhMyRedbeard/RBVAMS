<?php

namespace Tests\Feature;

use App\Services\Installation;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InstallationTest extends TestCase
{
    private string $basePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->basePath = storage_path('framework/testing/install-'.bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($this->basePath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->basePath);

        parent::tearDown();
    }

    public function test_prepare_creates_environment_key_and_missing_runtime_folders(): void
    {
        file_put_contents($this->basePath.'/.env.example', "APP_NAME=RBVAMS\nAPP_KEY=\nDB_CONNECTION=mysql\n");

        $installation = new Installation($this->basePath);
        $actions = $installation->prepare();

        $this->assertFileExists($this->basePath.'/.env');
        $contents = (string) file_get_contents($this->basePath.'/.env');
        $this->assertMatchesRegularExpression('/^APP_KEY=base64:\S+$/m', $contents);
        $this->assertNotEmpty($actions);
        $this->assertFileDoesNotExist($installation->lockPath());

        foreach ([
            'storage/app',
            'storage/app/public',
            'storage/app/private',
            'storage/framework/cache',
            'storage/framework/sessions',
            'storage/framework/views',
            'storage/logs',
            'bootstrap/cache',
        ] as $folder) {
            $this->assertDirectoryExists($this->basePath.'/'.$folder);
        }

        preg_match('/^APP_KEY=(.*)$/m', $contents, $match);
        $this->assertSame([], $installation->prepare(), 'A second run must not change an already prepared installation.');
        $this->assertSame($match[1], $this->envValue('.env', 'APP_KEY'));
    }

    public function test_prepare_adds_key_to_existing_environment_without_replacing_other_values(): void
    {
        file_put_contents($this->basePath.'/.env', "APP_NAME=My VA\nAPP_KEY=\nDB_DATABASE=custom_db\n");

        $installation = new Installation($this->basePath);
        $actions = $installation->prepare();

        $this->assertContains('Generated a new application key in .env.', $actions);
        $this->assertMatchesRegularExpression('/^APP_KEY=base64:\S+$/m', (string) file_get_contents($this->basePath.'/.env'));
        $this->assertSame('My VA', $this->envValue('.env', 'APP_NAME'));
        $this->assertSame('custom_db', $this->envValue('.env', 'DB_DATABASE'));
    }

    public function test_prepare_does_nothing_when_installation_is_locked(): void
    {
        file_put_contents($this->basePath.'/.env.example', "APP_KEY=\n");
        File::ensureDirectoryExists(dirname((new Installation($this->basePath))->lockPath()));
        file_put_contents((new Installation($this->basePath))->lockPath(), "{}");

        $installation = new Installation($this->basePath);

        $this->assertSame([], $installation->prepare());
        $this->assertFileDoesNotExist($this->basePath.'/.env');
        $this->assertDirectoryDoesNotExist($this->basePath.'/storage/framework/views');
    }

    public function test_requirements_check_bundled_dependencies_and_built_assets(): void
    {
        file_put_contents($this->basePath.'/.env.example', "APP_KEY=\n");
        $installation = new Installation($this->basePath);
        $installation->prepare();

        $checks = collect($installation->requirements())->keyBy('label');

        $this->assertFalse($checks['PHP dependencies (vendor folder)']['ok']);
        $this->assertFalse($checks['Built front-end assets']['ok']);
        $this->assertFalse($installation->requirementsPass());

        File::ensureDirectoryExists($this->basePath.'/vendor');
        file_put_contents($this->basePath.'/vendor/autoload.php', "<?php\n");
        File::ensureDirectoryExists($this->basePath.'/public/build');
        file_put_contents($this->basePath.'/public/build/manifest.json', '{}');

        $checks = collect($installation->requirements())->keyBy('label');

        $this->assertTrue($checks['PHP dependencies (vendor folder)']['ok']);
        $this->assertTrue($checks['Built front-end assets']['ok']);
        $this->assertTrue($installation->requirementsPass());
    }

    private function envValue(string $file, string $key): ?string
    {
        $contents = (string) file_get_contents($this->basePath.'/'.$file);

        return preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', $contents, $match) ? $match[1] : null;
    }
}

<?php

namespace App\Services;

use App\Models\Pilot;
use App\Models\Setting;
use Database\Seeders\AirportSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

class Installation
{
    public function __construct(private readonly string $basePath) {}

    public function lockPath(): string
    {
        return $this->basePath.'/storage/app/installed.lock';
    }

    public function envPath(): string
    {
        return $this->basePath.'/.env';
    }

    public function isInstalled(): bool
    {
        return is_file($this->lockPath());
    }

    /**
     * Prepare files and folders the browser installer can create without a terminal.
     *
     * @return array<int, string> Actions taken during this call.
     */
    public function prepare(): array
    {
        if ($this->isInstalled()) {
            return [];
        }

        $done = [];
        $envPath = $this->envPath();
        $envExisted = is_file($envPath);
        $originalMtime = $envExisted ? filemtime($envPath) : false;
        $templatePath = $this->basePath.'/.env.example';
        $contents = $envExisted
            ? (string) file_get_contents($envPath)
            : (is_file($templatePath) ? (string) file_get_contents($templatePath) : '');
        $canWriteEnv = $envExisted ? is_writable($envPath) : is_writable($this->basePath);

        if ($contents !== '' && $canWriteEnv) {
            $updated = $contents;

            if (! preg_match('/^APP_KEY=base64:\S+$/m', $updated)) {
                $key = 'base64:'.base64_encode(random_bytes(32));
                $updated = preg_match('/^APP_KEY=.*$/m', $updated)
                    ? (string) preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, $updated, 1)
                    : rtrim($updated)."\nAPP_KEY=".$key."\n";
            }

            if ($updated !== $contents && @file_put_contents($envPath, $updated, LOCK_EX) !== false) {
                if ($originalMtime !== false && @touch($envPath, $originalMtime)) {
                    clearstatcache(true, $envPath);
                }

                $done[] = $envExisted
                    ? 'Generated a new application key in .env.'
                    : 'Created .env from .env.example and generated an application key.';
            }
        }

        $folders = [
            'storage/app',
            'storage/app/public',
            'storage/app/private',
            'storage/framework/cache',
            'storage/framework/cache/data',
            'storage/framework/cache/locks',
            'storage/framework/sessions',
            'storage/framework/views',
            'storage/framework/testing',
            'storage/logs',
            'bootstrap/cache',
        ];

        foreach ($folders as $folder) {
            $path = $this->basePath.'/'.$folder;

            if (! is_dir($path)) {
                @mkdir($path, 0775, true);
            }
        }

        return $done;
    }

    /**
     * Requirements shown on the first installer screen.
     *
     * @return array<int, array{group: string, label: string, ok: bool, detail: string}>
     */
    public function requirements(): array
    {
        $extensions = [
            'pdo_mysql' => 'MySQL database driver (PDO MySQL)',
            'mbstring' => 'Multibyte string support',
            'openssl' => 'OpenSSL encryption',
            'ctype' => 'Character type checks',
            'fileinfo' => 'File information',
            'tokenizer' => 'PHP tokenizer',
            'xml' => 'XML support',
            'curl' => 'HTTP client (cURL)',
        ];

        $checks = [];

        $vendorReady = is_file($this->basePath.'/vendor/autoload.php');
        $assetsReady = is_file($this->basePath.'/public/build/manifest.json');

        $checks[] = [
            'group' => 'Installation files',
            'label' => 'PHP dependencies (vendor folder)',
            'ok' => $vendorReady,
            'detail' => $vendorReady ? 'Included' : 'Missing - upload the full release archive, or run composer install if you have terminal access',
        ];

        $checks[] = [
            'group' => 'Installation files',
            'label' => 'Built front-end assets',
            'ok' => $assetsReady,
            'detail' => $assetsReady ? 'Included' : 'Missing - upload the release archive with public/build, or run npm ci and npm run build if you have terminal access',
        ];

        $checks[] = [
            'group' => 'Server',
            'label' => 'PHP 8.3 or newer',
            'ok' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'detail' => 'Running PHP '.PHP_VERSION,
        ];

        foreach ($extensions as $extension => $label) {
            $checks[] = [
                'group' => 'Server',
                'label' => $label,
                'ok' => extension_loaded($extension),
                'detail' => extension_loaded($extension) ? 'Enabled' : 'Missing',
            ];
        }

        $envExists = is_file($this->envPath());
        $envWritable = $envExists ? is_writable($this->envPath()) : is_writable($this->basePath());

        $checks[] = [
            'group' => 'Permissions',
            'label' => 'Environment file (.env) is writable',
            'ok' => $envWritable,
            'detail' => $envWritable ? 'Writable' : ($envExists ? '.env is not writable' : 'Project folder is not writable'),
        ];

        $paths = [
            'storage/app' => 'storage/app',
            'storage/framework/cache' => 'storage/framework/cache',
            'storage/framework/sessions' => 'storage/framework/sessions',
            'storage/framework/views' => 'storage/framework/views',
            'storage/logs' => 'storage/logs',
            'bootstrap/cache' => 'bootstrap/cache',
        ];

        foreach ($paths as $path => $label) {
            $fullPath = $this->basePath.'/'.$path;
            $writable = is_dir($fullPath) && is_writable($fullPath);

            $checks[] = [
                'group' => 'Permissions',
                'label' => $label.' is writable',
                'ok' => $writable,
                'detail' => $writable ? 'Writable' : 'Not writable',
            ];
        }

        return $checks;
    }

    public function requirementsPass(): bool
    {
        foreach ($this->requirements() as $check) {
            if (! $check['ok']) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check the MySQL credentials before changing any files.
     *
     * @param  array{host: string, port: int|string, database: string, username: string, password: ?string}  $database
     */
    public function testDatabase(array $database): void
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $database['host'],
            (int) $database['port'],
            $database['database'],
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ];

        try {
            new PDO($dsn, $database['username'], (string) ($database['password'] ?? ''), $options);
        } catch (PDOException $exception) {
            $message = $exception->getMessage();

            if (str_contains($message, 'Unknown database')) {
                throw new RuntimeException('The database "'.$database['database'].'" does not exist. Create an empty database in your hosting control panel (for example with phpMyAdmin), then check the exact database name and try again.');
            }

            if (str_contains($message, 'Access denied')) {
                throw new RuntimeException('Could not connect to MySQL: '.$message.' Check the database name, username and password from your hosting control panel. On shared hosting, make sure the database user is added to the database.');
            }

            if (preg_match('/connection refused|no such file or directory|getaddrinfo|name or service not known|php_network_getaddresses/i', $message)) {
                throw new RuntimeException('Could not reach the database server at '.$database['host'].':'.(int) $database['port'].'. Check the database host and port from your hosting control panel. On shared hosting, try "localhost" and "127.0.0.1" in turn.');
            }

            throw new RuntimeException('Could not connect to MySQL: '.$message);
        }
    }

    /**
     * Run the full installation: environment, schema, reference data, admin and settings.
     *
     * @param  array{
     *     app_url: string,
     *     airline_name: string,
     *     airline_icao: string,
     *     admin: array{name: string, email: string, password: string},
     *     database: array{host: string, port: int|string, database: string, username: string, password: ?string}
     * }  $data
     */
    public function install(array $data): void
    {
        $this->testDatabase($data['database']);
        $this->writeEnvironment($data);

        try {
            Artisan::call('config:clear');
        } catch (Throwable) {
            // Clearing a cache that does not exist is safe to ignore.
        }

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => $data['database']['host'],
            'database.connections.mysql.port' => (string) $data['database']['port'],
            'database.connections.mysql.database' => $data['database']['database'],
            'database.connections.mysql.username' => $data['database']['username'],
            'database.connections.mysql.password' => (string) ($data['database']['password'] ?? ''),
            'app.url' => $data['app_url'],
        ]);

        DB::purge('mysql');

        $this->runArtisan('migrate', ['--force' => true], 'Database migration failed');
        $this->runArtisan('db:seed', ['--class' => AirportSeeder::class, '--force' => true], 'Airport seeding failed');

        Pilot::query()->updateOrCreate(
            ['email' => mb_strtolower(trim($data['admin']['email']))],
            [
                'name' => $data['admin']['name'],
                'password' => Hash::make($data['admin']['password']),
                'is_active' => true,
                'is_admin' => true,
            ],
        );

        $defaults = [
            'airline.name' => $data['airline_name'],
            'airline.icao' => strtoupper($data['airline_icao']),
            'airline.tagline' => 'A virtual airline built for the joy of flight — and nothing you will never use.',
            'site.description' => 'Book a flight, file a PIREP and help write the route map. One fleet, one ledger, one clean platform.',
            'contact.email' => $data['admin']['email'],
            'currency.symbol' => '$',
            'footer.text' => 'A lean virtual airline, built for the joy of flight.',
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        app(Settings::class)->flush();
        $this->linkPublicStorage();
        $this->markInstalled();

        try {
            Artisan::call('optimize:clear');
        } catch (Throwable) {
            // The install is complete even if a cache clear is not available.
        }
    }

    /**
     * Add the public storage link when the server allows it. Uploaded media still
     * works through /media/{file} when symlinks are not available.
     */
    private function linkPublicStorage(): void
    {
        $target = $this->basePath.'/storage/app/public';
        $link = $this->basePath.'/public/storage';

        if (is_link($link) || file_exists($link) || ! is_dir($target) || ! is_writable(dirname($link))) {
            return;
        }

        if (function_exists('symlink')) {
            @symlink($target, $link);
        }
    }

    public function markInstalled(): void
    {
        File::ensureDirectoryExists(dirname($this->lockPath()));
        File::put($this->lockPath(), json_encode([
            'installed_at' => now()->toIso8601String(),
            'php' => PHP_VERSION,
        ], JSON_PRETTY_PRINT).PHP_EOL);
    }

    /**
     * Write the database and application settings to .env.
     *
     * @param  array{
     *     app_url: string,
     *     admin: array{email: string},
     *     database: array{host: string, port: int|string, database: string, username: string, password: ?string}
     * }  $data
     */
    public function writeEnvironment(array $data): void
    {
        $path = $this->envPath();
        $originalMtime = is_file($path) ? filemtime($path) : false;
        $template = is_file($path)
            ? (string) file_get_contents($path)
            : (is_file($this->basePath.'/.env.example') ? (string) file_get_contents($this->basePath.'/.env.example') : '');

        if (! preg_match('/^APP_KEY=base64:\S+$/m', $template)) {
            $template = $this->putEnvValue($template, 'APP_KEY', 'base64:'.base64_encode(random_bytes(32)));
        }

        $values = [
            'APP_NAME' => 'RBVAMS',
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_URL' => rtrim($data['app_url'], '/'),
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $data['database']['host'],
            'DB_PORT' => (string) $data['database']['port'],
            'DB_DATABASE' => $data['database']['database'],
            'DB_USERNAME' => $data['database']['username'],
            'DB_PASSWORD' => (string) ($data['database']['password'] ?? ''),
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
            'QUEUE_CONNECTION' => 'sync',
            'LOG_LEVEL' => 'warning',
        ];

        foreach ($values as $key => $value) {
            $template = $this->putEnvValue($template, $key, $value);
        }

        if (@file_put_contents($path, $template, LOCK_EX) === false) {
            throw new RuntimeException('RBVAMS could not write to the .env file. Check file permissions and try again.');
        }

        // `php artisan serve` restarts itself when .env gets a newer timestamp.
        // Keep the old timestamp so the installer request is not cut off mid-run;
        // the next request reads the new contents from disk anyway.
        if ($originalMtime !== false && @touch($path, $originalMtime)) {
            clearstatcache(true, $path);
        }
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function runArtisan(string $command, array $parameters, string $failureMessage): void
    {
        try {
            $exitCode = Artisan::call($command, $parameters);
        } catch (Throwable $exception) {
            throw new RuntimeException($failureMessage.': '.$exception->getMessage());
        }

        if ($exitCode !== 0) {
            $output = trim((string) preg_replace('/\e\[[0-9;]*m/', '', strip_tags(Artisan::output())));
            $output = $output !== '' ? mb_substr($output, 0, 600) : 'Unknown error.';

            throw new RuntimeException($failureMessage.': '.$output);
        }
    }

    private function putEnvValue(string $contents, string $key, string $value): string
    {
        $line = $key.'='.$this->formatEnvValue($value);
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

        if (preg_match($pattern, $contents)) {
            return (string) preg_replace_callback($pattern, fn () => $line, $contents, 1);
        }

        return rtrim($contents)."\n".$line."\n";
    }

    private function formatEnvValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/^[A-Za-z0-9_.,:\/@+\-]+$/', $value)) {
            return $value;
        }

        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
    }
}

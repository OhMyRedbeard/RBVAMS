<?php

namespace App\Services;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;
use Throwable;

class Maintenance
{
    public function __construct(
        private readonly Settings $settings,
        private readonly Migrator $migrator,
    ) {}

    public function runMigrations(): string
    {
        try {
            $pending = $this->pendingMigrationCount();
        } catch (Throwable $exception) {
            throw new RuntimeException('Database migration failed: '.$exception->getMessage());
        }

        $this->runArtisan('migrate', ['--force' => true], 'Database migration failed');

        if ($pending === 0) {
            return 'Database is up to date. No migrations were run.';
        }

        return 'Database migrations completed. '.$pending.' '.($pending === 1 ? 'migration was' : 'migrations were').' run.';
    }

    public function clearCaches(): string
    {
        $this->runArtisan('optimize:clear', [], 'Cache clear failed');
        $this->settings->flush();

        return 'Application caches cleared.';
    }

    private function pendingMigrationCount(): int
    {
        $files = $this->migrator->getMigrationFiles([database_path('migrations')]);

        $ran = $this->migrator->repositoryExists()
            ? $this->migrator->getRepository()->getRan()
            : [];

        return count(array_diff(array_keys($files), $ran));
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function runArtisan(string $command, array $parameters, string $failureMessage): string
    {
        try {
            $exitCode = Artisan::call($command, $parameters);
        } catch (Throwable $exception) {
            throw new RuntimeException($failureMessage.': '.$exception->getMessage());
        }

        $output = trim((string) preg_replace('/\e\[[0-9;]*m/', '', strip_tags((string) Artisan::output())));

        if ($exitCode !== 0) {
            throw new RuntimeException($failureMessage.': '.($output !== '' ? mb_substr($output, 0, 500) : 'Unknown error.'));
        }

        return $output;
    }
}

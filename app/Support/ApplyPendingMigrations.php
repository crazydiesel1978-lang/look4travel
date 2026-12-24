<?php

namespace App\Support;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ApplyPendingMigrations
{
    private static bool $running = false;

    public function __construct(private Migrator $migrator) {}

    public function handle(): void
    {
        if (self::$running || $this->isMigrateCommand()) {
            return;
        }

        self::$running = true;

        try {
            if (! $this->repositoryReady()) {
                return;
            }

            $this->apply();
        } catch (Throwable $exception) {
            if (! $this->repositoryReady()) {
                return;
            }

            report($exception);

            throw $exception;
        } finally {
            self::$running = false;
        }
    }

    public function apply(): void
    {
        if (! $this->repositoryReady()) {
            return;
        }

        if ($this->pendingMigrations() === []) {
            return;
        }

        $this->withLock(function (): void {
            if ($this->pendingMigrations() === []) {
                return;
            }

            Artisan::call('migrate', [
                '--force' => true,
                '--no-interaction' => true,
            ]);
        });
    }

    /**
     * @return list<string>
     */
    public function pendingMigrations(): array
    {
        if (! $this->repositoryReady()) {
            return [];
        }

        $ran = $this->migrator->getRepository()->getRan();
        $files = array_keys($this->migrator->getMigrationFiles($this->migrationPaths()));

        return array_values(array_diff($files, $ran));
    }

    /**
     * @return list<string>
     */
    private function migrationPaths(): array
    {
        return array_values(array_unique([
            ...$this->migrator->paths(),
            database_path('migrations'),
        ]));
    }

    private function withLock(callable $callback): void
    {
        try {
            Cache::lock('schema.migrate', 180)->block(60, $callback);
        } catch (Throwable) {
            $callback();
        }
    }

    private function isMigrateCommand(): bool
    {
        if (! app()->runningInConsole()) {
            return false;
        }

        $command = $_SERVER['argv'][1] ?? '';

        return str_starts_with($command, 'migrate');
    }

    private function repositoryReady(): bool
    {
        try {
            return $this->migrator->repositoryExists();
        } catch (Throwable) {
            return false;
        }
    }
}

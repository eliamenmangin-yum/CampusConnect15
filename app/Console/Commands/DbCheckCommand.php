<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;

class DbCheckCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'db:check';

    /**
     * The console command description.
     */
    protected $description = 'Run a safe, read-only database connectivity check (SELECT 1 and migrations table check)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connection = (string) config('database.default');
        $connConfig = config("database.connections.{$connection}", []);
        $driver = (string) ($connConfig['driver'] ?? $connection);

        $this->info('CampusConnect Read-Only Database Connectivity Check');
        $this->line('--------------------------------------------------');
        $this->line('Environment:          ' . config('app.env'));
        $this->line('Config cached:        ' . ($this->laravel->configurationIsCached() ? 'yes' : 'no'));
        $this->line('Log channel:          ' . config('logging.default'));
        $this->line('Session driver:       ' . config('session.driver'));
        $this->line('APP_KEY configured:   ' . (filled(config('app.key')) ? 'yes' : 'NO (missing)'));
        $this->line("Default connection:   {$connection} (driver: {$driver})");
        $this->line('pdo_mysql loaded:     ' . (extension_loaded('pdo_mysql') ? 'yes' : 'NO (missing)'));

        $this->line('DB_URL configured:    ' . (filled($connConfig['url'] ?? null) ? 'yes (overrides host/db)' : 'no'));
        $this->line('DB_HOST configured:   ' . (filled($connConfig['host'] ?? null) ? 'yes' : 'NO (missing)'));
        $this->line('DB_PORT configured:   ' . (filled($connConfig['port'] ?? null) ? (string) $connConfig['port'] : 'NO (missing)'));
        $this->line('DB_DATABASE set:      ' . (filled($connConfig['database'] ?? null) ? 'yes' : 'NO (missing)'));
        $this->line('DB_USERNAME set:      ' . (filled($connConfig['username'] ?? null) ? 'yes' : 'NO (missing)'));
        $this->line('DB_PASSWORD set:      ' . (filled($connConfig['password'] ?? null) ? 'yes' : 'NO (missing)'));

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $sslCaAttr = PHP_VERSION_ID >= 80500 && class_exists(\Pdo\Mysql::class)
                ? \Pdo\Mysql::ATTR_SSL_CA
                : PDO::MYSQL_ATTR_SSL_CA;

            $options = is_array($connConfig['options'] ?? null) ? $connConfig['options'] : [];
            $sslCaPath = $options[$sslCaAttr] ?? null;

            $this->line('MYSQL_ATTR_SSL_CA:    ' . (filled($sslCaPath) ? 'configured' : 'NOT configured'));
            if (filled($sslCaPath)) {
                $exists = is_file((string) $sslCaPath);
                $readable = $exists && is_readable((string) $sslCaPath);
                $this->line('CA file exists:       ' . ($exists ? 'yes' : 'NO (file missing)'));
                $this->line('CA file readable:     ' . ($readable ? 'yes' : 'NO (unreadable)'));
            }
        }

        try {
            $result = DB::connection($connection)->select('SELECT 1 AS ok');
            $ok = isset($result[0]->ok) ? (int) $result[0]->ok : null;
            $this->info("SELECT 1 result:      OK ({$ok})");
        } catch (\Throwable $e) {
            $this->error('SELECT 1 result:      FAILED');
            $this->error('Error:                ' . $this->sanitizeError($e->getMessage(), $connConfig));

            return self::FAILURE;
        }

        try {
            $hasMigrations = Schema::connection($connection)->hasTable('migrations');
            $this->line('migrations table:     ' . ($hasMigrations ? 'exists' : 'DOES NOT EXIST'));
            if ($hasMigrations) {
                $count = DB::connection($connection)->table('migrations')->count();
                $this->line("migrations count:     {$count}");
            }

            $hasUsers = Schema::connection($connection)->hasTable('users');
            $this->line('users table:          ' . ($hasUsers ? 'exists' : 'DOES NOT EXIST'));
        } catch (\Throwable $e) {
            $this->error('schema check:         FAILED');
            $this->error('Error:                ' . $this->sanitizeError($e->getMessage(), $connConfig));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Ensure sensitive values are never echoed in error output.
     */
    private function sanitizeError(string $message, array $connConfig): string
    {
        foreach (['password', 'username', 'host', 'database'] as $key) {
            $val = $connConfig[$key] ?? null;
            if (is_string($val) && $val !== '') {
                $message = str_replace($val, "[{$key}]", $message);
            }
        }

        return $message;
    }
}

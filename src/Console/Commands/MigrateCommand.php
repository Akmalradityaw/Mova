<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;
use Mova\Database\Migrator;

class MigrateCommand extends BaseCommand
{
    protected string $signature = 'migrate';
    protected string $description = 'Run all database migrations (--tenant=ID for tenant DB)';

    public function execute(Input $input): int
    {
        $version = Application::VERSION;

        $M = $this->CLI_MINT ?? "\033[36;1m";
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        $dbName = $_ENV['DB_DATABASE'] ?? env('DB_DATABASE', 'mova_db');
        $driver = $_ENV['DB_CONNECTION'] ?? env('DB_CONNECTION', 'mysql');
        $host = $_ENV['DB_HOST'] ?? env('DB_HOST', '127.0.0.1');
        $port = $_ENV['DB_PORT'] ?? env('DB_PORT', '3306');

        // ─── 1. Resolve connection (default DB or --tenant) ────────
        [$db, $target] = $this->resolveConnection($input, $driver, $dbName, $host, $port);

        // ─── Header UI & Metadata Badge ──────────────────────────────
        $this->line('');
        $this->line("  \033[42;30;1m MOVA MIGRATE \033[0m {$M}v{$version}{$R}  {$S}[{$target}]{$R}");
        $this->line('');

        if (!$db) {
            return 1;
        }

        // ─── 2. Check Migration Folder & Files ────────────────────────────
        $migrationPath = $this->basePath('database/migrations');

        if (!is_dir($migrationPath) || count(glob($migrationPath . '/*.php')) === 0) {
            $this->line("  \033[43;30;1m INFO \033[0m No migration file found in {$W}database/migrations/{$R}");
            $this->line("  {$D}Tip: Create a new migration with 'php verse make:migration create_users_table'{$R}");
            $this->line('');
            return 0;
        }

        // ─── 3. Execute Migrator ─────────────────────────────────────
        $migrator = new Migrator($db, $migrationPath);
        $startTime = microtime(true);

        try {
            $migrations = $migrator->run();
        } catch (\Throwable $e) {
            $this->line("  \033[41;37;1m ERROR \033[0m Failed to run migration: " . $e->getMessage());
            $this->line('');
            return 1;
        }

        if (empty($migrations)) {
            $this->line("  \033[43;30;1m INFO \033[0m Database already up-to-date. No new migrations.");
            $this->line('');
            return 0;
        }

        // ─── 4. Render Log Output ────────────────────────────────────
        foreach ($migrations as $migration) {
            $fileDuration = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);
            $this->line(sprintf("  \033[32;1m[ MIGRATED ]\033[0m  %-52s {$S}(%s){$R}", $W . $migration . $R, $fileDuration));
        }

        $count = count($migrations);
        $totalTime = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);

        $this->line('');
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line("  \033[42;30;1m SUCCESS \033[0m Successfully ran {$W}{$count}{$R} migration file(s) {$S}(total: {$totalTime}){$R}.");
        $this->line('');

        return 0;
    }

    /**
     * Display label for the migration target (default DB or tenant).
     */
    public function targetLabel(Input $input, string $driver, string $dbName, string $host, string $port): string
    {
        $tenant = $input->option('tenant');

        if ($tenant !== null && $tenant !== '') {
            return "tenant '{$tenant}'";
        }

        return "{$driver} ➔ {$host}:{$port} / {$dbName}";
    }

    /**
     * Resolve the database connection, honoring --tenant=<id> which
     * switches to the tenant database via TenantManager.
     *
     * @return array{0: mixed, 1: string} [Connection|null, target label]
     */
    public function resolveConnection(Input $input, string $driver, string $dbName, string $host, string $port): array
    {
        $tenant = $input->option('tenant');

        if ($tenant !== null && $tenant !== '') {
            try {
                $manager = $this->app->make('tenant');
            } catch (\Throwable) {
                $manager = new \Mova\Database\TenantManager($this->app);
            }

            try {
                $manager->switchTo((string) $tenant);

                return [$manager->connection(), "tenant '{$tenant}'"];
            } catch (\Throwable $e) {
                $this->line("  \033[41;37;1m ERROR \033[0m " . $e->getMessage());
                $this->line('');

                return [null, "tenant '{$tenant}'"];
            }
        }

        return [$this->ensureDatabaseConnection($driver, $dbName, $host, $port), "{$driver} ➔ {$host}:{$port} / {$dbName}"];
    }

    /**
     * Ensure the database connection is active. If not present, offer to
     * auto-create the database.
     */
    public function ensureDatabaseConnection(string $driver, string $dbName, string $host, string $port): mixed
    {
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        try {
            $db = $this->app->make('db');

            // Force physical PDO connection test
            if (method_exists($db, 'getPdo')) {
                $db->getPdo();
            } elseif (method_exists($db, 'query')) {
                $db->query('SELECT 1');
            }

            return $db;
        } catch (\Throwable $e) {
            if ($this->isMissingDatabaseError($e, $dbName)) {
                $this->line("  \033[33;1m[!] DATABASE NOT FOUND\033[0m  Database {$W}'{$dbName}'{$R} not found yet.");
                
                if ($this->confirm("      Do you want to create database '{$dbName}' automatically?")) {
                    $this->line('');
                    if ($this->createDatabase($driver, $dbName, $host, $port)) {
                        $this->line("  \033[32;1m[ DONE ]\033[0m Database {$W}'{$dbName}'{$R} created successfully.");
                        $this->line('');

                        try {
                            if (method_exists($this->app, 'forget')) {
                                $this->app->forget('db');
                            }
                            return $this->app->make('db');
                        } catch (\Throwable $retryException) {
                            $e = $retryException;
                        }
                    }
                }
            }

            $this->line('');
            $this->line("  \033[41;37;1m ERROR \033[0m Failed to connect to database server.");
            $this->line("  {$D}Make sure your MySQL/Database server service is running.{$R}");
            $this->line("  {$S}Detail: {$e->getMessage()}{$R}");
            $this->line('');
            return null;
        }
    }

    protected function isMissingDatabaseError(\Throwable $e, string $dbName): bool
    {
        $msg = strtolower($e->getMessage());
        return str_contains($msg, 'unknown database') ||
               str_contains($msg, 'does not exist') ||
               str_contains($msg, '1049') ||
               str_contains($msg, strtolower($dbName));
    }

    protected function createDatabase(string $driver, string $dbName, string $host, string $port): bool
    {
        try {
            if ($driver === 'sqlite') {
                $path = $dbName === ':memory:' ? $dbName : $this->basePath($dbName);
                if (!file_exists($path) && $path !== ':memory:') {
                    @mkdir(dirname($path), 0755, true);
                    file_put_contents($path, '');
                }
                return true;
            }

            $user = $_ENV['DB_USERNAME'] ?? env('DB_USERNAME', 'root');
            $pass = $_ENV['DB_PASSWORD'] ?? env('DB_PASSWORD', '');

            $dsn = "mysql:host={$host};port={$port}";
            $pdo = new \PDO($dsn, $user, $pass, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");

            return true;
        } catch (\Throwable $e) {
            $this->line("  \033[41;37;1m ERROR \033[0m Failed to create database: " . $e->getMessage());
            return false;
        }
    }
}
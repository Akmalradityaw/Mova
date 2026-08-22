<?php

namespace Mova\Database;

class Migrator
{
    protected Connection $connection;
    protected string $path;
    protected string $table;

    public function __construct(Connection $connection, string $path)
    {
        $this->connection = $connection;
        $this->path = $path;
        $this->table = config('database.migrations_table', 'migrations');
        $this->ensureMigrationTable();
    }

    protected function ensureMigrationTable(): void
    {
        Schema::setConnection($this->connection);

        if (Schema::hasTable($this->table)) {
            return;
        }

        if ($this->connection->getDriver() === 'sqlite') {
            $this->connection->execute(
                "CREATE TABLE `{$this->table}` (
                    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                    `migration` VARCHAR(255) NOT NULL,
                    `batch` INTEGER NOT NULL
                )"
            );
        } else {
            $this->connection->execute(
                "CREATE TABLE `{$this->table}` (
                    `id` INTEGER PRIMARY KEY AUTO_INCREMENT,
                    `migration` VARCHAR(255) NOT NULL,
                    `batch` INTEGER NOT NULL
                )"
            );
        }
    }

    /**
     * Run pending migrations.
     */
    public function run(): array
    {
        $files = $this->getPendingMigrations();

        if (empty($files)) {
            return [];
        }

        $batch = $this->getNextBatchNumber();
        $migrated = [];

        foreach ($files as $file) {
            $migration = require $file;
            $fileName = basename($file);

            if (is_object($migration) && method_exists($migration, 'up')) {
                $migration->up();
                $this->markAsMigrated($fileName, $batch);
                $migrated[] = $fileName;
            }
        }

        return $migrated;
    }

    /**
     * Rollback last batch or a specific step.
     */
    public function rollback(int $step = 1): array
    {
        $batches = $this->getLastBatches($step);

        if (empty($batches)) {
            return [];
        }

        $rolledBack = [];
        $migrations = $this->getMigrationsInBatches($batches);

        foreach (array_reverse($migrations) as $migration) {
            $file = $this->path . DIRECTORY_SEPARATOR . $migration;

            if (file_exists($file)) {
                $instance = require $file;
                if (is_object($instance) && method_exists($instance, 'down')) {
                    $instance->down();
                    $this->removeMigration($migration);
                    $rolledBack[] = $migration;
                }
            }
        }

        return $rolledBack;
    }

    /**
     * Fresh: drop all tables, re-run all migrations.
     */
    public function fresh(): array
    {
        $this->dropAllTables();

        $this->connection->execute("DROP TABLE IF EXISTS `{$this->table}`");
        $this->ensureMigrationTable();

        return $this->run();
    }

    /**
     * Get migration status.
     */
    public function status(): array
    {
        $files = glob($this->path . DIRECTORY_SEPARATOR . '*.php');
        sort($files);

        $status = [];
        $migratedFiles = $this->getMigratedFiles();

        foreach ($files as $file) {
            $fileName = basename($file);
            $status[] = [
                'migration' => $fileName,
                'status' => in_array($fileName, $migratedFiles) ? 'Migrated' : 'Pending',
            ];
        }

        return $status;
    }

    /**
     * Run seeder(s).
     */
    public function seed(?string $class = null): array
    {
        $seederPath = $this->path . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'seeders';
        $seeded = [];

        if ($class) {
            $file = $seederPath . DIRECTORY_SEPARATOR . $class . '.php';
            if (file_exists($file)) {
                $instance = $this->loadSeeder($file, $class);
                if ($instance !== null) {
                    $instance->run();
                    $seeded[] = $class;
                }
            }
        } else {
            $files = glob($seederPath . DIRECTORY_SEPARATOR . '*.php');
            foreach ($files as $file) {
                $className = basename($file, '.php');
                $instance = $this->loadSeeder($file, $className);
                if ($instance !== null) {
                    $instance->run();
                    $seeded[] = $className;
                }
            }
        }

        return $seeded;
    }

    /**
     * Load seeder: anonymous class (return object) or named class.
     */
    protected function loadSeeder(string $file, string $className): mixed
    {
        $instance = require $file;

        if (is_object($instance) && method_exists($instance, 'run')) {
            return $instance;
        }

        $fqcn = 'Database\\Seeders\\' . $className;
        if (class_exists($fqcn) && method_exists($fqcn, 'run')) {
            return new $fqcn();
        }

        return null;
    }

    // ─── Helpers ────────────────────────────

    protected function getPendingMigrations(): array
    {
        $files = glob($this->path . DIRECTORY_SEPARATOR . '*.php');
        sort($files);

        $migrated = $this->getMigratedFiles();

        return array_values(array_filter($files, function ($file) use ($migrated) {
            return !in_array(basename($file), $migrated, true);
        }));
    }

    protected function getMigratedFiles(): array
    {
        $results = $this->connection->fetchAll(
            "SELECT migration FROM `{$this->table}` ORDER BY id ASC"
        );
        return array_column($results, 'migration');
    }

    protected function getNextBatchNumber(): int
    {
        $result = $this->connection->fetch(
            "SELECT MAX(batch) as max_batch FROM `{$this->table}`"
        );
        return ($result['max_batch'] ?? 0) + 1;
    }

    protected function markAsMigrated(string $file, int $batch): void
    {
        $this->connection->insert(
            "INSERT INTO `{$this->table}` (migration, batch) VALUES (?, ?)",
            [$file, $batch]
        );
    }

    protected function removeMigration(string $file): void
    {
        $this->connection->execute(
            "DELETE FROM `{$this->table}` WHERE migration = ?",
            [$file]
        );
    }

    protected function getLastBatches(int $step): array
    {
        $results = $this->connection->fetchAll(
            "SELECT DISTINCT batch FROM `{$this->table}` ORDER BY batch DESC LIMIT {$step}"
        );
        return array_column($results, 'batch');
    }

    protected function getMigrationsInBatches(array $batches): array
    {
        if (empty($batches)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($batches), '?'));
        $results = $this->connection->fetchAll(
            "SELECT migration FROM `{$this->table}` WHERE batch IN ({$placeholders}) ORDER BY id DESC",
            $batches
        );
        return array_column($results, 'migration');
    }

    protected function dropAllTables(): void
    {
        $connection = $this->connection;
        $driver = $connection->getDriver();

        if ($driver === 'sqlite') {
            $tables = $connection->fetchAll(
                "SELECT name FROM sqlite_master WHERE type='table' AND name != 'sqlite_sequence'"
            );
            foreach ($tables as $table) {
                $connection->execute("DROP TABLE IF EXISTS `{$table['name']}`");
            }
        } else {
            $database = $connection->fetch("SELECT DATABASE()");
            $name = $database['DATABASE()'] ?? null;

            $connection->execute("SET FOREIGN_KEY_CHECKS = 0");
            $tables = $connection->fetchAll(
                "SELECT TABLE_NAME FROM information_schema.tables WHERE TABLE_SCHEMA = ?",
                [$name]
            );
            foreach ($tables as $table) {
                $connection->execute("DROP TABLE IF EXISTS `{$table['TABLE_NAME']}`");
            }
            $connection->execute("SET FOREIGN_KEY_CHECKS = 1");
        }
    }
}
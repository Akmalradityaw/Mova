<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;
use Mova\Database\Migrator;

class MigrateFreshCommand extends BaseCommand
{
    protected string $signature = 'migrate:fresh';
    protected string $description = 'Drop all tables + re-migrate';

    public function execute(Input $input): int
    {
        $version = Application::VERSION;
        $withSeed = $input->hasOption('seed');
        $force = $input->hasOption('force');
        $env = $_ENV['APP_ENV'] ?? env('APP_ENV', 'local');

        $M = $this->CLI_MINT ?? "\033[36;1m";
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        $dbName = $_ENV['DB_DATABASE'] ?? env('DB_DATABASE', 'mova_db');
        $driver = $_ENV['DB_CONNECTION'] ?? env('DB_CONNECTION', 'mysql');
        $host = $_ENV['DB_HOST'] ?? env('DB_HOST', '127.0.0.1');
        $port = $_ENV['DB_PORT'] ?? env('DB_PORT', '3306');

        $this->line('');
        $this->line("  \033[41;37;1m MOVA MIGRATE FRESH \033[0m {$M}v{$version}{$R}  {$S}[{$driver} ➔ {$host}:{$port} / {$dbName}]{$R}");
        $this->line('');

        // Protection: Do not allow dropping DB in Production environment without --force
        if (strtolower($env) === 'production' && !$force) {
            $this->line("  \033[41;37;1m PROTECTION GUARD \033[0m This command is denied on PRODUCTION environment.");
            $this->line("  {$D}Use the '--force' flag if you are absolutely sure you want to delete all production data.{$R}");
            $this->line('');
            return 1;
        }

        if (!$this->confirm("  \033[31;1m[ WARNING ] This action will DELETE ALL TABLES in database '{$dbName}'. Continue?\033[0m")) {
            $this->line("  {$S}Operation cancelled by user.{$R}");
            $this->line('');
            return 0;
        }

        // Verify connection & auto-create if DB is missing
        $migrateCmd = new MigrateCommand($this->app);
        $db = $migrateCmd->ensureDatabaseConnection($driver, $dbName, $host, $port);

        if (!$db) {
            return 1;
        }

        $migrationPath = $this->basePath('database/migrations');
        $migrator = new Migrator($db, $migrationPath);

        $this->line('');
        $this->line("  {$S}➜{$R}  Dropping and rebuilding the entire database schema...");

        $startTime = microtime(true);
        $migrations = $migrator->fresh();

        foreach ($migrations as $migration) {
            $this->line("  \033[32;1m[ RECREATED ]\033[0m  {$W}{$migration}{$R}");
        }

        $count = count($migrations);
        $totalTime = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);

        $this->line('');
        $this->line("  \033[42;30;1m SUCCESS \033[0m Successfully refreshed database: {$W}{$count}{$R} table(s) rebuilt {$S}({$totalTime}){$R}.");

        // Run the seeder if the --seed option is included
        if ($withSeed) {
            $this->line('');
            $this->line("  {$S}➜{$R}  Running database seeder...");
            $seedStart = microtime(true);
            $seeded = $migrator->seed();

            foreach ($seeded as $seeder) {
                $this->line("     \033[32;1m[ SEEDED ]\033[0m  {$W}{$seeder}{$R}");
            }

            $seedTime = sprintf('%.2fms', (microtime(true) - $seedStart) * 1000);
            $this->line("  \033[42;30;1m SUCCESS \033[0m Seeder finished executing {$S}({$seedTime}){$R}.");
        }

        $this->line('');
        return 0;
    }
}
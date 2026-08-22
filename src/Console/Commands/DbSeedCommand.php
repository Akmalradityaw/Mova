<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;
use Mova\Database\Migrator;

class DbSeedCommand extends BaseCommand
{
    protected string $signature = 'db:seed';
    protected string $description = 'Run database seeder (--class=SeederName)';

    public function execute(Input $input): int
    {
        $startTime = microtime(true);
        $version = Application::VERSION;
        $class = $input->option('class');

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
        $this->line("  \033[42;30;1m MOVA DB SEED \033[0m {$M}v{$version}{$R}  {$S}[{$driver} ➔ {$host}:{$port} / {$dbName}]{$R}");
        $this->line('');

        // Reuse auto-connect & verification from MigrateCommand
        $migrateCmd = new MigrateCommand($this->app);
        $db = $migrateCmd->ensureDatabaseConnection($driver, $dbName, $host, $port);

        if (!$db) {
            return 1;
        }

        $migrationPath = $this->basePath('database/migrations');
        $migrator = new Migrator($db, $migrationPath);

        try {
            $seeded = $migrator->seed($class);
        } catch (\Throwable $e) {
            $this->line("  \033[41;37;1m ERROR \033[0m Failed to run seeder: " . $e->getMessage());
            $this->line('');
            return 1;
        }

        if (empty($seeded)) {
            $this->line("  \033[43;30;1m INFO \033[0m No seeder was run.");
            $this->line('');
            return 0;
        }

        foreach ($seeded as $seeder) {
            $this->line(sprintf("  \033[32;1m[ SEEDED ]\033[0m    %-52s", $W . $seeder . $R));
        }

        $count = count($seeded);
        $totalTime = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);

        $this->line('');
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line("  \033[42;30;1m SUCCESS \033[0m Database seeding finished: {$W}{$count}{$R} seeder(s) run {$S}({$totalTime}){$R}.");
        $this->line('');

        return 0;
    }
}
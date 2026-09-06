<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;
use Mova\Database\Migrator;

class MigrateRollbackCommand extends BaseCommand
{
    protected string $signature = 'migrate:rollback';
    protected string $description = 'Rollback last migration (--step=N --tenant=ID)';

    public function execute(Input $input): int
    {
        $version = Application::VERSION;
        $step = (int) $input->option('step', 1);

        $M = $this->CLI_MINT ?? "\033[36;1m";
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        $dbName = $_ENV['DB_DATABASE'] ?? env('DB_DATABASE', 'mova_db');
        $driver = $_ENV['DB_CONNECTION'] ?? env('DB_CONNECTION', 'mysql');
        $host = $_ENV['DB_HOST'] ?? env('DB_HOST', '127.0.0.1');
        $port = $_ENV['DB_PORT'] ?? env('DB_PORT', '3306');

        $migrateCmd = new MigrateCommand($this->app);
        [$db, $target] = $migrateCmd->resolveConnection($input, $driver, $dbName, $host, $port);

        $this->line('');
        $this->line("  \033[43;30;1m MOVA ROLLBACK \033[0m {$M}v{$version}{$R}  {$D}rolling back {$step} batch step(s) [{$target}]{$R}");
        $this->line('');

        if (!$db) {
            return 1;
        }

        $migrationPath = $this->basePath('database/migrations');
        $migrator = new Migrator($db, $migrationPath);

        $startTime = microtime(true);
        $rolledBack = $migrator->rollback($step);

        if (empty($rolledBack)) {
            $this->line("  \033[43;30;1m INFO \033[0m No active migration needs to be rolled back.");
            $this->line('');
            return 0;
        }

        foreach ($rolledBack as $migration) {
            $this->line("  \033[31;1m[ ROLLED BACK ]\033[0m  {$S}←{$R}  {$W}{$migration}{$R}");
        }

        $count = count($rolledBack);
        $totalTime = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);

        $this->line('');
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line("  \033[42;30;1m SUCCESS \033[0m Rollback finished: {$W}{$count}{$R} file(s) reverted {$S}({$totalTime}){$R}.");
        $this->line('');

        return 0;
    }
}
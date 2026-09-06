<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;
use Mova\Database\Migrator;

class MigrateStatusCommand extends BaseCommand
{
    protected string $signature = 'migrate:status';
    protected string $description = 'Show status of all migrations (--tenant=ID for tenant DB)';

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

        $migrateCmd = new MigrateCommand($this->app);
        [$db, $target] = $migrateCmd->resolveConnection($input, $driver, $dbName, $host, $port);

        $this->line('');
        $this->line("  \033[42;30;1m MOVA MIGRATE STATUS \033[0m {$M}v{$version}{$R}  {$S}[{$target}]{$R}");
        $this->line('');

        if (!$db) {
            return 1;
        }

        $migrationPath = $this->basePath('database/migrations');
        $migrator = new Migrator($db, $migrationPath);

        $status = $migrator->status();

        if (empty($status)) {
            $this->line("  \033[43;30;1m INFO \033[0m No migration file found in {$W}database/migrations/{$R}");
            $this->line('');
            return 0;
        }

        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line("  {$D}STATUS       MIGRATION FILE                                      BATCH{$R}");
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");

        $migratedCount = 0;
        $pendingCount = 0;

        foreach ($status as $row) {
            $isMigrated = $row['status'] === 'Migrated';
            
            if ($isMigrated) {
                $migratedCount++;
                $badge = "\033[42;30;1m RAN \033[0m";
                $fileColor = $W;
            } else {
                $pendingCount++;
                $badge = "\033[100;37;1m PENDING \033[0m";
                $fileColor = $S;
            }

            $batchInfo = $row['batch'] ?? ($isMigrated ? '1' : '-');
            $this->line(sprintf("  %-12s %-52s %s", $badge, $fileColor . $row['migration'] . $R, $D . $batchInfo . $R));
        }

        $totalCount = count($status);

        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line("  {$S}Summary:{$R} {$W}{$totalCount}{$R} Total {$S}|{$R} \033[32;1m{$migratedCount} Migrated\033[0m {$S}|{$R} \033[33;1m{$pendingCount} Pending\033[0m");
        $this->line('');

        return 0;
    }
}
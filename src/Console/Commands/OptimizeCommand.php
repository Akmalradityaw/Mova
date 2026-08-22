<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;

class OptimizeCommand extends BaseCommand
{
    protected string $signature = 'optimize';
    protected string $description = 'Optimize application for production';

    public function execute(Input $input): int
    {
        $version = Application::VERSION;

        $M = $this->CLI_MINT ?? "\033[36;1m";
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $B = $this->CLI_BOLD ?? "\033[1m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        $this->line('');
        $this->line("  \033[42;30;1m MOVA OPTIMIZE \033[0m {$M}v{$version}{$R}  {$D}optimizing application for production{$R}");
        $this->line('');

        // ─── Step 1: Configuration Cache ─────────────────────────────
        $this->line("  {$S}➜{$R}  Caching configuration files...");
        try {
            (new ConfigCacheCommand($this->app))->execute($input);
            $this->line("     \033[32;1m[ DONE ]\033[0m Configuration cached successfully.");
        } catch (\Throwable $e) {
            $this->line("     \033[31;1m[ FAIL ]\033[0m " . $e->getMessage());
        }

        $this->line('');

        // ─── Step 2: Clear Application Cache ─────────────────────────
        $this->line("  {$S}➜{$R}  Clearing temporary application cache...");
        try {
            (new CacheClearCommand($this->app))->execute($input);
            $this->line("     \033[32;1m[ DONE ]\033[0m Temporary cache cleared.");
        } catch (\Throwable $e) {
            $this->line("     \033[31;1m[ FAIL ]\033[0m " . $e->getMessage());
        }

        $this->line('');
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line("  \033[42;30;1m SUCCESS \033[0m Application optimized successfully for production environment.");
        $this->line('');

        return 0;
    }
}
<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;

class CacheClearCommand extends BaseCommand
{
    protected string $signature = 'cache:clear';
    protected string $description = 'Clear all application cache and compiled views';

    public function execute(Input $input): int
    {
        $startTime = microtime(true);
        $version = Application::VERSION;

        $M = $this->CLI_MINT ?? "\033[36;1m";
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        $this->line('');
        $this->line("  \033[42;30;1m MOVA CACHE CLEAR \033[0m {$M}v{$version}{$R}  {$D}clearing application caches{$R}");
        $this->line('');

        $targets = [
            'Framework Cache' => $this->storagePath('cache'),
            'Compiled Views'  => $this->storagePath('compiled'),
        ];

        $clearedFiles = 0;

        foreach ($targets as $label => $path) {
            $count = $this->clearDirectory($path);
            $clearedFiles += $count;
            $this->line(sprintf("  \033[32;1m[ CLEARED ]\033[0m  %-24s {$S}(%d file(s) removed){$R}", $W . $label . $R, $count));
        }

        $duration = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);

        $this->line('');
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line("  \033[42;30;1m SUCCESS \033[0m Cache cleared successfully: {$W}{$clearedFiles}{$R} files removed {$S}({$duration}){$R}.");
        $this->line('');

        return 0;
    }

    private function clearDirectory(string $path): int
    {
        if (!is_dir($path)) {
            return 0;
        }

        $count = 0;
        $files = glob($path . '/*');

        foreach ($files as $file) {
            if (is_file($file) && basename($file) !== '.gitkeep') {
                @unlink($file);
                $count++;
            } elseif (is_dir($file)) {
                $count += $this->clearDirectory($file);
                @rmdir($file);
            }
        }

        return $count;
    }
}
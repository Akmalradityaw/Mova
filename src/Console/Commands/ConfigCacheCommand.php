<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;

class ConfigCacheCommand extends BaseCommand
{
    protected string $signature = 'config:cache';
    protected string $description = 'Cache configuration for production';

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
        $this->line("  \033[42;30;1m MOVA CONFIG CACHE \033[0m {$M}v{$version}{$R}");
        $this->line('');

        $config = $this->app->getConfig();
        $relativePath = 'storage/cache/config.php';
        $cachePath = $this->storagePath('cache/config.php');
        $dir = dirname($cachePath);

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $content = '<?php return ' . var_export($config, true) . ';';
        file_put_contents($cachePath, $content);

        $duration = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);
        $clickablePath = $this->formatClickableLink($cachePath, $relativePath);

        $this->line("  \033[42;30;1m SUCCESS \033[0m Configuration cached successfully {$S}({$duration}){$R}.");
        $this->line("  {$S}➜ File:{$R} {$clickablePath}");
        $this->line('');

        return 0;
    }

    private function formatClickableLink(string $fullPath, string $display): string
    {
        $realPath = str_replace('\\', '/', realpath($fullPath) ?: $fullPath);
        $uri = 'file:///' . ltrim($realPath, '/');
        return "\033]8;;{$uri}\033\\\033[37;1;4m{$display}\033[0m\033]8;;\033\\ \033[90m(Ctrl+Click)\033[0m";
    }
}
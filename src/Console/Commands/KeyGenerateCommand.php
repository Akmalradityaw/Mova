<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;

class KeyGenerateCommand extends BaseCommand
{
    protected string $signature = 'key:generate';
    protected string $description = 'Generate application encryption key';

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
        $this->line("  \033[42;30;1m MOVA KEY GENERATOR \033[0m {$M}v{$version}{$R}");
        $this->line('');

        $envPath = $this->basePath('.env');

        if (!file_exists($envPath)) {
            $this->line("  \033[41;37;1m ERROR \033[0m File {$W}.env{$R} not found in project root.");
            $this->line("  {$D}Tip: Copy .env.example to .env with the command 'cp .env.example .env'{$R}");
            $this->line('');
            return 1;
        }

        $key = bin2hex(random_bytes(32));
        $content = file_get_contents($envPath);

        if (str_contains($content, 'APP_KEY=')) {
            $content = preg_replace('/APP_KEY=.*/', 'APP_KEY=' . $key, $content);
        } else {
            $content = rtrim($content) . "\nAPP_KEY={$key}\n";
        }

        file_put_contents($envPath, $content);

        $this->line("  {$S}➜{$R}  Application Key successfully updated in file {$W}.env{$R}");
        $this->line('');
        $this->line("  \033[42;30;1m KEY \033[0m  {$M}{$key}{$R}");
        $this->line('');

        return 0;
    }
}
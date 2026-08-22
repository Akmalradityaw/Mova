<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;
use Mova\Console\Stub;

class MakeCommandCommand extends BaseCommand
{
    protected string $signature = 'make:command';
    protected string $description = 'Create new Command (write operation use case)';

    public function execute(Input $input): int
    {
        $startTime = microtime(true);
        $name = $input->argument(1);

        $M = $this->CLI_MINT ?? "\033[36;1m";
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        if (!$name) {
            $this->line('');
            $this->line("  \033[41;37;1m ERROR \033[0m Command name is required.");
            $this->line("  {$D}Example: php verse make:command CreateOrderCommand or Order/CreateOrder{$R}");
            $this->line('');
            return 1;
        }

        // Normalization & Sub-namespace
        $name = str_replace(['/', '\\'], '/', $name);
        $name = str_replace('.php', '', $name);

        $parts = explode('/', $name);
        $className = array_pop($parts);
        if (!str_ends_with($className, 'Command')) {
            $className .= 'Command';
        }

        $subNamespace = !empty($parts) ? '\\' . implode('\\', $parts) : '';
        $subFolder = !empty($parts) ? implode('/', $parts) . '/' : '';

        $namespace = "App\\UseCases\\Commands{$subNamespace}";
        $relativePath = "app/UseCases/Commands/{$subFolder}{$className}.php";
        $path = $this->appPath("UseCases/Commands/{$subFolder}{$className}.php");

        // Overwrite Guard
        if (file_exists($path) && !$input->hasOption('force')) {
            if (!$this->confirm("  {$S}[!] File '{$className}.php' already exists. Overwrite?{$R}")) {
                $this->line("  {$S}Operation cancelled.{$R}");
                return 0;
            }
        }

        // Generate Stub
        (new Stub())->generate('command', $path, [
            'namespace' => $namespace,
            'class'     => $className,
        ]);

        $duration = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);
        $clickablePath = $this->formatClickableLink($path, $relativePath);

        $this->line('');
        $this->line("  \033[42;30;1m CREATED \033[0m Command {$W}{$className}{$R} {$S}({$duration}){$R}");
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
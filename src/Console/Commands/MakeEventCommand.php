<?php

namespace Mova\Console\Commands;

use Mova\Console\Input;
use Mova\Console\Stub;

class MakeEventCommand extends BaseCommand
{
    protected string $signature = 'make:event';
    protected string $description = 'Create new Domain Event';

    public function execute(Input $input): int
    {
        $startTime = microtime(true);
        $name = $input->argument(1);

        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        if (!$name) {
            $this->line('');
            $this->line("  \033[41;37;1m ERROR \033[0m Domain Event name is required.");
            $this->line("  {$D}Example: php verse make:event OrderCreated{$R}");
            $this->line('');
            return 1;
        }

        $name = str_replace(['/', '\\'], '/', $name);
        $name = str_replace('.php', '', $name);

        $parts = explode('/', $name);
        $className = array_pop($parts);
        if (!str_ends_with($className, 'Event') && !str_ends_with($className, 'ed')) {
            $className .= 'Event';
        }

        $subNamespace = !empty($parts) ? '\\' . implode('\\', $parts) : '';
        $subFolder = !empty($parts) ? implode('/', $parts) . '/' : '';

        $namespace = "App\\Domain\\Events{$subNamespace}";
        $relativePath = "app/Domain/Events/{$subFolder}{$className}.php";
        $path = $this->appPath("Domain/Events/{$subFolder}{$className}.php");

        if (file_exists($path) && !$input->hasOption('force')) {
            if (!$this->confirm("  {$S}[!] Domain Event '{$className}' already exists. Overwrite?{$R}")) {
                $this->line("  {$S}Operation cancelled.{$R}");
                return 0;
            }
        }

        (new Stub())->generate('event', $path, [
            'namespace' => $namespace,
            'class'     => $className,
        ]);

        $duration = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);

        $this->line('');
        $this->line("  \033[42;30;1m CREATED \033[0m Domain Event {$W}{$className}{$R} {$S}({$duration}){$R}");
        $this->line("  {$S}➜ File:{$R} " . $this->formatClickableLink($path, $relativePath));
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
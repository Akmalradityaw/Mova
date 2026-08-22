<?php

namespace Mova\Console\Commands;

use Mova\Console\Input;
use Mova\Console\Stub;

class MakeDTOCommand extends BaseCommand
{
    protected string $signature = 'make:dto';
    protected string $description = 'Create new Data Transfer Object (DTO)';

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
            $this->line("  \033[41;37;1m ERROR \033[0m DTO name is required.");
            $this->line("  {$D}Example: php verse make:dto Order/CreateOrderData{$R}");
            $this->line('');
            return 1;
        }

        $name = str_replace(['/', '\\'], '/', $name);
        $name = str_replace('.php', '', $name);

        $parts = explode('/', $name);
        $className = array_pop($parts);
        $subNamespace = !empty($parts) ? '\\' . implode('\\', $parts) : '';
        $subFolder = !empty($parts) ? implode('/', $parts) . '/' : '';

        $namespace = "App\\DTOs{$subNamespace}";
        $relativePath = "app/DTOs/{$subFolder}{$className}.php";
        $path = $this->appPath("DTOs/{$subFolder}{$className}.php");

        if (file_exists($path) && !$input->hasOption('force')) {
            if (!$this->confirm("  {$S}[!] DTO '{$className}' already exists. Overwrite?{$R}")) {
                $this->line("  {$S}Operation cancelled.{$R}");
                return 0;
            }
        }

        (new Stub())->generate('dto', $path, [
            'namespace' => $namespace,
            'class'     => $className,
        ]);

        $duration = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);

        $this->line('');
        $this->line("  \033[42;30;1m CREATED \033[0m DTO {$W}{$className}{$R} {$S}({$duration}){$R}");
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
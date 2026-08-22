<?php

namespace Mova\Console\Commands;

use Mova\Console\Input;
use Mova\Console\Stub;

class MakeMigrationCommand extends BaseCommand
{
    protected string $signature = 'make:migration';
    protected string $description = 'Create new database migration file';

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
            $this->line("  \033[41;37;1m ERROR \033[0m Migration name is required.");
            $this->line("  {$D}Example: php verse make:migration create_products_table{$R}");
            $this->line('');
            return 1;
        }

        $table = $this->extractTableName($name);
        $fileName = date('Y_m_d_His') . '_' . $this->toSnake($name) . '.php';
        $relativePath = "database/migrations/{$fileName}";
        $path = $this->basePath($relativePath);

        (new Stub())->generate('migration', $path, ['table' => $table]);

        $duration = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);

        $this->line('');
        $this->line("  \033[42;30;1m CREATED \033[0m Migration {$W}{$fileName}{$R} {$S}({$duration}){$R}");
        $this->line("  {$S}➜ Table:{$R} {$W}{$table}{$R}");
        $this->line("  {$S}➜ File:{$R}  " . $this->formatClickableLink($path, $relativePath));
        $this->line('');

        return 0;
    }

    private function toSnake(string $name): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', str_replace('-', ' ', $name)));
    }

    private function extractTableName(string $name): string
    {
        $snake = $this->toSnake(str_replace('_table', '_table', $name));

        if (str_starts_with($snake, 'create_') && str_ends_with($snake, '_table')) {
            return substr($snake, 7, -6);
        }

        $snake = rtrim($snake, '_table');
        return $snake === '' ? $name : $snake;
    }

    private function formatClickableLink(string $fullPath, string $display): string
    {
        $realPath = str_replace('\\', '/', realpath($fullPath) ?: $fullPath);
        $uri = 'file:///' . ltrim($realPath, '/');
        return "\033]8;;{$uri}\033\\\033[37;1;4m{$display}\033[0m\033]8;;\033\\ \033[90m(Ctrl+Click)\033[0m";
    }
}
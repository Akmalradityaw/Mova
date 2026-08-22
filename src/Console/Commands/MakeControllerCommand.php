<?php

namespace Mova\Console\Commands;

use Mova\Console\Input;
use Mova\Console\Stub;

class MakeControllerCommand extends BaseCommand
{
    protected string $signature = 'make:controller';
    protected string $description = 'Create new Controller file';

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
            $this->line("  \033[41;37;1m ERROR \033[0m Controller name is required.");
            $this->line("  {$D}Example: php verse make:controller Api/v1/ProductController --resource{$R}");
            $this->line('');
            return 1;
        }

        $isResource = $input->hasOption('resource');

        // Normalization & Sub-namespace
        $name = str_replace(['/', '\\'], '/', $name);
        $name = str_replace('.php', '', $name);

        $parts = explode('/', $name);
        $className = array_pop($parts);
        if (!str_ends_with($className, 'Controller')) {
            $className .= 'Controller';
        }

        $subNamespace = !empty($parts) ? '\\' . implode('\\', $parts) : '';
        $subFolder = !empty($parts) ? implode('/', $parts) . '/' : '';

        $namespace = "App\\Http\\Controllers{$subNamespace}";
        $relativePath = "app/Http/Controllers/{$subFolder}{$className}.php";
        $path = $this->appPath("Http/Controllers/{$subFolder}{$className}.php");

        // Overwrite Guard
        if (file_exists($path) && !$input->hasOption('force')) {
            if (!$this->confirm("  {$S}[!] Controller '{$className}' already exists. Overwrite?{$R}")) {
                $this->line("  {$S}Operation cancelled.{$R}");
                return 0;
            }
        }

        $stub = new Stub();
        $replacements = [
            'namespace' => $namespace,
            'class'     => $className,
        ];

        if ($isResource) {
            $content = $stub->render('controller.resource', $replacements);
        } else {
            $replacements['view'] = strtolower(str_replace('Controller', '', $className));
            $content = $stub->render('controller', $replacements);
        }

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($path, $content);

        $duration = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);
        $typeTag = $isResource ? 'Resource Controller' : 'Controller';

        $this->line('');
        $this->line("  \033[42;30;1m CREATED \033[0m {$typeTag} {$W}{$className}{$R} {$S}({$duration}){$R}");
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
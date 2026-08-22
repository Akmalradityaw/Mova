<?php

namespace Mova\Console\Commands;

use Mova\Console\Input;
use Mova\Console\Stub;

class MakeModelCommand extends BaseCommand
{
    protected string $signature = 'make:model';
    protected string $description = 'Create new Model (options: -mcsrf)';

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
            $this->line("  \033[41;37;1m ERROR \033[0m Model name is required.");
            $this->line("  {$D}Example: php verse make:model Product -mcsrf{$R}");
            $this->line('');
            return 1;
        }

        $name = str_replace(['/', '\\'], '/', $name);
        $name = str_replace('.php', '', $name);

        $parts = explode('/', $name);
        $className = ucfirst(array_pop($parts));
        $subNamespace = !empty($parts) ? '\\' . implode('\\', $parts) : '';
        $subFolder = !empty($parts) ? implode('/', $parts) . '/' : '';

        $withMigration  = $input->hasOption('m');
        $withController = $input->hasOption('c');
        $withSeeder     = $input->hasOption('s');
        $withResource   = $input->hasOption('r');
        $withFactory    = $input->hasOption('f');

        $stub = new Stub();
        $generatedFiles = [];

        // ── 1. Model ──────────────────────────────────────────────────
        $modelNamespace = "App\\Entities{$subNamespace}";
        $modelRelative = "app/Entities/{$subFolder}{$className}.php";
        $modelPath = $this->appPath("Entities/{$subFolder}{$className}.php");

        $stub->generate('model', $modelPath, [
            'namespace' => $modelNamespace,
            'class'     => $className,
            'table'     => $this->getTableName($className),
        ]);
        $generatedFiles['Model'] = [$modelPath, $modelRelative];

        // ── 2. Migration ──────────────────────────────────────────────
        if ($withMigration) {
            $tableName = $this->getTableName($className);
            $migName = date('Y_m_d_His') . "_create_{$tableName}_table.php";
            $migRelative = "database/migrations/{$migName}";
            $migPath = $this->basePath($migRelative);

            $stub->generate('migration', $migPath, ['table' => $tableName]);
            $generatedFiles['Migration'] = [$migPath, $migRelative];
        }

        // ── 3. Controller ─────────────────────────────────────────────
        if ($withController || $withResource) {
            $controllerName = $className . 'Controller';
            $ctrlRelative = "app/Http/Controllers/{$subFolder}{$controllerName}.php";
            $ctrlPath = $this->appPath("Http/Controllers/{$subFolder}{$controllerName}.php");

            $ctrlReplacements = [
                'namespace' => "App\\Http\\Controllers{$subNamespace}",
                'class'     => $controllerName,
            ];

            if ($withResource) {
                $content = $stub->render('controller.resource', $ctrlReplacements);
            } else {
                $content = $stub->render('controller', $ctrlReplacements + [
                    'view' => $this->getTableName($className) . '.index',
                ]);
            }

            $dir = dirname($ctrlPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            file_put_contents($ctrlPath, $content);
            $generatedFiles['Controller'] = [$ctrlPath, $ctrlRelative];
        }

        // ── 4. Seeder ─────────────────────────────────────────────────
        if ($withSeeder) {
            $seederName = $className . 'Seeder';
            $seederRelative = "database/seeders/{$seederName}.php";
            $seederPath = $this->basePath($seederRelative);

            $stub->generate('seeder', $seederPath, ['class' => $seederName]);
            $generatedFiles['Seeder'] = [$seederPath, $seederRelative];
        }

        // ── 5. Factory ────────────────────────────────────────────────
        if ($withFactory) {
            $factoryName = $className . 'Factory';
            $factoryRelative = "database/factories/{$factoryName}.php";
            $factoryPath = $this->basePath($factoryRelative);

            $dir = dirname($factoryPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $stub->generate('factory', $factoryPath, [
                'class'  => $factoryName,
                'entity' => $className,
            ]);
            $generatedFiles['Factory'] = [$factoryPath, $factoryRelative];
        }

        $duration = sprintf('%.2fms', (microtime(true) - $startTime) * 1000);

        // Render Summary
        $this->line('');
        $this->line("  \033[42;30;1m SCAFFOLD COMPLETE \033[0m Entity {$W}{$className}{$R} {$S}({$duration}){$R}");
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");

        foreach ($generatedFiles as $type => [$full, $rel]) {
            $this->line(sprintf("  %-12s %s", $S . "├─ " . $type . ":" . $R, $this->formatClickableLink($full, $rel)));
        }

        $this->line('');
        return 0;
    }

    private function getTableName(string $className): string
    {
        $table = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $className));
        return $table . 's';
    }

    private function formatClickableLink(string $fullPath, string $display): string
    {
        $realPath = str_replace('\\', '/', realpath($fullPath) ?: $fullPath);
        $uri = 'file:///' . ltrim($realPath, '/');
        return "\033]8;;{$uri}\033\\\033[37;1;4m{$display}\033[0m\033]8;;\033\\ \033[90m(Ctrl+Click)\033[0m";
    }
}
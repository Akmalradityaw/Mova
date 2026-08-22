<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;

class ListCommand extends BaseCommand
{
    protected string $signature = 'list';
    protected string $description = 'Show all available commands';
    protected array $aliases = ['--help', '-h'];

    public function execute(Input $input): int
    {
        $version = Application::VERSION;

        $M = $this->CLI_MINT ?? "\033[36;1m";
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $B = $this->CLI_BOLD ?? "\033[1m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        // ─── Header UI ────────────────────────────────────────────────
        $this->line('');
        $this->line("  \033[42;30;1m MOVA VERSE \033[0m {$M}v{$version}{$R}  {$D}Clean architecture for enterprise{$R}");
        $this->line('');
        $this->line("  {$S}Usage:{$R}  php verse {$M}<command>{$R} {$S}[options] [arguments]{$R}");
        $this->line("  {$S}Help:{$R}   php verse help {$M}<command>{$R}");
        $this->line('');

        // ─── Grouped Command Data ─────────────────────────────────
        $groups = [
            'BASIC COMMANDS' => [
                'version'    => 'Show MOVA Framework version',
                'list'       => 'Show all available commands',
                'welcome'    => 'Show MOVA welcome screen',
                'help <cmd>' => 'Show help instructions for a specific command',
            ],
            'DEVELOPMENT SERVER' => [
                'start'             => 'Run development server (alias: serve)',
                'start --port=8080' => 'Run server on custom port',
            ],
            'GENERATORS (SCAFFOLDING)' => [
                'make:controller' => 'Create new Controller (--resource for 7 CRUD routes)',
                'make:model'      => 'Create new Entity/Model (-mcsrf for complete)',
                'make:command'    => 'Create CQRS Command + Handler',
                'make:action'     => 'Create Single Responsibility Action class',
                'make:event'      => 'Create Domain Event class',
                'make:dto'        => 'Create Data Transfer Object class',
                'make:enum'       => 'Create Backed Enum class',
                'make:resource'   => 'Create API Resource Transformer',
                'make:migration'  => 'Create new migration schema file',
                'make:middleware' => 'Create HTTP Middleware filter',
                'make:view'       => 'Create template view .glass',
            ],
            'DATABASE' => [
                'migrate'          => 'Run all database migrations',
                'migrate:fresh'    => 'Drop all tables & re-migrate (--seed)',
                'migrate:rollback' => 'Rollback last migration (--step=N)',
                'migrate:status'   => 'Show status of all migration files',
                'db:seed'          => 'Run database Seeder (--class=Name)',
            ],
            'UTILITY' => [
                'tinker'       => 'Open PHP interactive shell (REPL)',
                'route:list'   => 'View all registered HTTP routes',
                'test'         => 'Run MOVA test suite (zero-dependency runner)',
                'key:generate' => 'Generate application encryption key',
                'cache:clear'  => 'Clear all application cache',
                'config:cache' => 'Cache configuration for production environment',
                'optimize'     => 'Optimize application performance for production',
            ],
        ];

        // ─── Render Command List ───────────────────────────────────
        foreach ($groups as $title => $commands) {
            $this->line("  {$W}{$B}{$title}{$R}");
            $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");

            foreach ($commands as $cmd => $desc) {
                // Highlight built-in command argument or flag
                $formattedCmd = preg_replace_callback('/(<[^>]+>|--[a-z0-9=-]+)/i', function ($matches) use ($S, $M) {
                    return "{$S}{$matches[0]}{$M}";
                }, $cmd);

                $this->line(sprintf("  {$M}%-28s{$R}  {$D}%s{$R}", $formattedCmd, $desc));
            }

            $this->line('');
        }

        return 0;
    }
}
<?php

namespace Mova\Console\Commands;

use Mova\Console\Input;

class HelpCommand extends BaseCommand
{
    protected string $signature = 'help';
    protected string $description = 'Show help for a command';
    protected array $aliases = ['-h'];

    public function execute(Input $input): int
    {
        $target = $input->argument(1);

        if (!$target) {
            $this->line('');
            $this->line('MOVA Framework - Verse CLI Help');
            $this->line('');
            $this->line('  Usage: php verse <command> [arguments] [options]');
            $this->line('');
            $this->line('  View full list:  php verse list');
            $this->line('  Command help:    php verse help <command>');
            $this->line('');
            return 0;
        }

        $kernel = $this->app->make(\Mova\Console\Kernel::class);

        foreach ($kernel->resolveCommands() as $command) {
            if ($command->getName() === $target || in_array($target, $command->getAliases(), true)) {
                $aliases = empty($command->getAliases()) ? '-' : implode(', ', $command->getAliases());

                $this->line('');
                $this->info($command->getName() . ' — ' . $command->getDescription());
                $this->line('  Aliases:   ' . $aliases);
                $this->line('  Usage: php verse ' . $command->getName() . ' [arguments] [options]');
                $this->line('');
                return 0;
            }
        }

        $this->error("Command '{$target}' not found.");
        $this->line('Use php verse list to see the command list.');
        return 1;
    }
}
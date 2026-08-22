<?php

namespace Mova\Console;

use Mova\Application;
use Mova\Console\Commands\BaseCommand;

abstract class Kernel
{
    protected Application $app;

    /**
     * Built-in framework commands.
     */
    protected array $frameworkCommands = [
        Commands\WelcomeCommand::class,
        Commands\ListCommand::class,
        Commands\HelpCommand::class,
        Commands\VersionCommand::class,

        // Generators
        Commands\MakeControllerCommand::class,
        Commands\MakeModelCommand::class,
        Commands\MakeCommandCommand::class,
        Commands\MakeMigrationCommand::class,
        Commands\MakeMiddlewareCommand::class,
        Commands\MakeViewCommand::class,
        Commands\MakeActionCommand::class,
        Commands\MakeEventCommand::class,
        Commands\MakeDTOCommand::class,
        Commands\MakeEnumCommand::class,
        Commands\MakeResourceCommand::class,

        // Database
        Commands\MigrateCommand::class,
        Commands\MigrateFreshCommand::class,
        Commands\MigrateRollbackCommand::class,
        Commands\MigrateStatusCommand::class,
        Commands\DbSeedCommand::class,

        // Server & Utility
        Commands\ServeCommand::class,
        Commands\RouteListCommand::class,
        Commands\TestCommand::class,
        Commands\KeyGenerateCommand::class,
        Commands\CacheClearCommand::class,
        Commands\ConfigCacheCommand::class,
        Commands\OptimizeCommand::class,

        // Tinker
        Commands\TinkerCommand::class,
    ];

    /**
     * Dev-defined commands (override in App\Console\Kernel).
     */
    abstract protected function commands(): array;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Merge framework + app commands.
     */
    public function registeredCommands(): array
    {
        return array_merge($this->frameworkCommands, $this->commands());
    }

    /**
     * Resolve all command instances (once only).
     * @return BaseCommand[]
     */
    public function resolveCommands(): array
    {
        static $commands = null;

        if ($commands !== null) {
            return $commands;
        }

        $commands = [];
        foreach ($this->registeredCommands() as $commandClass) {
            $commands[] = new $commandClass($this->app);
        }

        return $commands;
    }

    /**
     * Handle incoming CLI request.
     */
    public function handle(array $argv): int
    {
        $input = ArgvParser::parse($argv);

        // Default: welcome screen (not list).
        // Flags --help/-h and --version/-v map to related commands.
        $commandName = $input->argument(0);
        if ($commandName === null) {
            if ($input->hasOption('help') || $input->hasOption('h')) {
                $commandName = 'help';
            } elseif ($input->hasOption('version') || $input->hasOption('v')) {
                $commandName = 'version';
            } else {
                $commandName = 'welcome';
            }
        }

        foreach ($this->resolveCommands() as $command) {
            if ($command->getName() === $commandName || in_array($commandName, $command->getAliases(), true)) {
                return $command->execute($input);
            }
        }

        fwrite(STDERR, "\033[31mCommand '{$commandName}' not found.\033[0m\n");
        fwrite(STDERR, "Use 'php verse list' to see the command list.\n");
        return 1;
    }
}
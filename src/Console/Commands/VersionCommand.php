<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;

class VersionCommand extends BaseCommand
{
    protected string $signature = 'version';
    protected string $description = 'Show MOVA Framework version';
    protected array $aliases = ['--version', '-v'];

    public function execute(Input $input): int
    {
        $version = Application::VERSION;
        $phpVersion = PHP_VERSION;
        $os = PHP_OS_FAMILY;

        $M = $this->CLI_MINT ?? "\033[36;1m";
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $B = $this->CLI_BOLD ?? "\033[1m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        $this->line('');
        $this->line("  \033[42;30;1m MOVA FRAMEWORK \033[0m {$M}v{$version}{$R}");
        $this->line('');
        $this->line("  {$S}➜{$R}  {$B}Tagline:{$R}       {$D}\"Clean architecture for enterprise\"{$R}");
        $this->line("  {$S}➜{$R}  {$B}Environment:{$R}   {$W}PHP {$phpVersion}{$R} {$D}({$os}){$R}");
        $this->line("  {$S}➜{$R}  {$B}Ecosystem:{$R}     {$S}Hexaverse Technology (Hexatech){$R}");
        $this->line('');

        return 0;
    }
}
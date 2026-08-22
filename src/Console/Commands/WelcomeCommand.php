<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;

class WelcomeCommand extends BaseCommand
{
    protected string $signature = 'welcome';
    protected string $description = 'Show MOVA Framework welcome screen';

    public function execute(Input $input): int
    {
        $version = Application::VERSION;

        $E = $this->CLI_EMERALD ?? "\033[32;1m";
        $M = $this->CLI_MINT ?? "\033[36;1m";
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $B = $this->CLI_BOLD ?? "\033[1m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        // ─── Modern ASCII Header ─────────────────────────────────────
        $this->line('');
        $this->line("  {$E}███╗   ███╗ ██████╗ ██╗   ██╗ █████╗ {$R}");
        $this->line("  {$E}████╗ ████║██╔═══██╗██║   ██║██╔══██╗{$R}");
        $this->line("  {$E}██╔████╔██║██║   ██║██║   ██║███████║{$R}");
        $this->line("  {$E}██║╚██╔╝██║██║   ██║╚██╗ ██╔╝██╔══██║{$R}");
        $this->line("  {$E}██║ ╚═╝ ██║╚██████╔╝ ╚████╔╝ ██║  ██║{$R}");
        $this->line("  {$E}╚═╝     ╚═╝ ╚═════╝   ╚═══╝  ╚═╝  ╚═╝{$R}");
        $this->line('');
        $this->line("  \033[42;30;1m MOVA \033[0m {$M}v{$version}{$R}  {$D}Clean architecture for enterprise{$R}");
        $this->line('');

        // ─── Quick Start Section ─────────────────────────────────────
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line("  {$W}{$B}GETTING STARTED{$R}");
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line('');
        $this->line("  {$M}php verse start{$R}        {$D}Run local development server{$R}");
        $this->line("  {$M}php verse tinker{$R}       {$D}Open PHP interactive shell (REPL){$R}");
        $this->line("  {$M}php verse list{$R}         {$D}View complete list of CLI commands{$R}");
        $this->line("  {$M}php verse help <cmd>{$R}   {$D}Detailed help for a specific command{$R}");
        $this->line('');

        // ─── Resources ───────────────────────────────────────────────
        $this->line("  {$S}Docs:{$R} {$D}https://docs.hexatech.tech/mova{$R}");
        $this->line("  {$S}Repo:{$R} {$D}https://github.com/hexatech/mova{$R}");
        $this->line('');

        return 0;
    }
}
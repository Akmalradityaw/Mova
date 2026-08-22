<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;

class ServeCommand extends BaseCommand
{
    protected string $signature = 'start';
    protected string $description = 'Run development server';
    protected array $aliases = ['serve'];

    public function execute(Input $input): int
    {
        $port = $input->option('port', '8000');
        $host = 'localhost';
        $version = Application::VERSION;

        $E = $this->CLI_EMERALD;
        $M = $this->CLI_MINT;
        $W = $this->CLI_WHITE;
        $S = $this->CLI_SLATE;
        $B = $this->CLI_BOLD;
        $D = $this->CLI_DIM;
        $R = $this->CLI_RESET;

        $publicPath = $this->basePath('public');

        // ─── Modern Sleek Header ───────────────────────────────────────
        $this->line('');
        $this->line("  \033[42;30;1m MOVA \033[0m {$M}v{$version}{$R}  {$D}development server ready{$R}");
        $this->line('');
        $this->line("  {$M}➜{$R}  {$B}Local:{$R}      {$M}http://{$host}:{$port}/{$R}");
        $this->line("  {$S}➜{$R}  {$S}Root:{$R}       {$D}{$publicPath}{$R}");
        $this->line("  {$S}➜{$R}  {$S}Shortcut:{$R}   {$S}Press {$W}Ctrl+C{$R}{$S} to stop the server{$R}");
        $this->line('');
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line("  {$D}TIME      METHOD  URL                                 STATUS     EXEC TIME{$R}");
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");

        // ─── Run Server Process ───────────────────────────────────
        $serverScript = $this->basePath('bin/server.php');

        if (!file_exists($serverScript)) {
            $this->error('bin/server.php not found in project root.');
            return 1;
        }

        $command = sprintf(
            'php -S %s:%s -t %s %s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($publicPath),
            escapeshellarg($serverScript)
        );

        $process = proc_open($command, [
            0 => STDIN,
            1 => STDOUT,
            2 => ['pipe', 'w'],
        ], $pipes);

        if (!is_resource($process)) {
            $this->error('Failed to run development server.');
            return 1;
        }

        register_shutdown_function(function () use ($process) {
            if (is_resource($process)) {
                $signal = defined('SIGINT') ? SIGINT : 2;
                proc_terminate($process, $signal);
                proc_close($process);
            }
        });

        // ─── Filter Stderr (Filter out built-in PHP noise logs) ─────────────
        $failedToListen = false;

        while (($line = fgets($pipes[2])) !== false) {
            if (str_contains($line, 'Failed to listen')) {
                $failedToListen = true;
            }

            // Filter out PHP internal noise (Accepted, Closing, Listening, etc.)
            if (preg_match('/Development Server .* started|Listening on http|Accepted|Closing|closing/i', $line)) {
                continue;
            }

            // Output our custom log
            fwrite(STDERR, $line);
        }

        fclose($pipes[2]);
        proc_close($process);

        if ($failedToListen) {
            $this->error("Failed to run development server. Port {$port} may already be in use.");
            return 1;
        }

        return 0;
    }
}
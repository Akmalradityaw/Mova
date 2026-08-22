<?php

namespace Mova\Console\Commands;

use Mova\Console\Input;

class TestCommand extends BaseCommand
{
    protected string $signature = 'test';
    protected string $description = 'Run MOVA test suite (zero-dependency runner)';

    public function execute(Input $input): int
    {
        $runner = $this->basePath('tests/run.php');

        if (!file_exists($runner)) {
            $this->error("Test runner not found: {$runner}");
            return 1;
        }

        $filter = $input->argument(1) ?? '';
        $cmd = PHP_BINARY . ' ' . escapeshellarg($runner);
        if ($filter !== '') {
            $cmd .= ' ' . escapeshellarg($filter);
        }

        $spec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $proc = proc_open($cmd, $spec, $pipes);
        if (!is_resource($proc)) {
            $this->error('Failed to run test runner.');
            return 1;
        }

        fclose($pipes[0]);

        // Stream stdout
        while (!feof($pipes[1])) {
            $line = fgets($pipes[1]);
            if ($line !== false) {
                fwrite(STDOUT, $line);
            }
        }

        // Stream stderr
        while (!feof($pipes[2])) {
            $line = fgets($pipes[2]);
            if ($line !== false) {
                fwrite(STDERR, $line);
            }
        }

        fclose($pipes[1]);
        fclose($pipes[2]);

        $exit = proc_close($proc);

        return is_int($exit) ? $exit : 1;
    }
}

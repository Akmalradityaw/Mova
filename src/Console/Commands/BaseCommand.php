<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;

abstract class BaseCommand
{
    protected Application $app;
    protected string $signature = '';
    protected string $description = '';
    protected array $aliases = [];

    // ─── MOVA Color Palette ──────────────────
    protected string $CLI_EMERALD = "\033[38;5;35m";
    protected string $CLI_MINT    = "\033[38;5;42m";
    protected string $CLI_WHITE   = "\033[37m";
    protected string $CLI_SLATE   = "\033[38;5;59m";
    protected string $CLI_RESET   = "\033[0m";
    protected string $CLI_BOLD    = "\033[1m";
    protected string $CLI_DIM     = "\033[2m";
    protected string $CLI_RED     = "\033[31m";
    protected string $CLI_YELLOW  = "\033[33m";

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function getName(): string
    {
        return $this->signature;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getAliases(): array
    {
        return $this->aliases;
    }

    abstract public function execute(Input $input): int;

    // ─── Output helpers ──────────────────────

    protected function info(string $message): void
    {
        fwrite(STDOUT, "{$this->CLI_EMERALD}{$message}{$this->CLI_RESET}\n");
    }

    protected function success(string $message): void
    {
        fwrite(STDOUT, "{$this->CLI_EMERALD}{$this->CLI_BOLD}OK{$this->CLI_RESET}  {$message}\n");
    }

    protected function warn(string $message): void
    {
        fwrite(STDOUT, "{$this->CLI_YELLOW}{$message}{$this->CLI_RESET}\n");
    }

    protected function error(string $message): void
    {
        fwrite(STDERR, "{$this->CLI_RED}{$this->CLI_BOLD}ERR{$this->CLI_RESET} {$message}\n");
    }

    protected function line(string $message): void
    {
        fwrite(STDOUT, "{$message}\n");
    }

    protected function muted(string $message): void
    {
        fwrite(STDOUT, "{$this->CLI_DIM}{$message}{$this->CLI_RESET}\n");
    }

    protected function heading(string $message): void
    {
        fwrite(STDOUT, "\n{$this->CLI_EMERALD}{$this->CLI_BOLD}{$message}{$this->CLI_RESET}\n\n");
    }

    protected function ask(string $question, string $default = ''): string
    {
        fwrite(STDOUT, "{$this->CLI_MINT}{$question}{$this->CLI_RESET} ");
        if ($default) {
            fwrite(STDOUT, "{$this->CLI_DIM}[{$default}]{$this->CLI_RESET} ");
        }
        return trim(fgets(STDIN)) ?: $default;
    }

    protected function confirm(string $question, bool $default = true): bool
    {
        $yes = $default ? 'Y' : 'y';
        $no = $default ? 'n' : 'N';
        fwrite(STDOUT, "{$this->CLI_MINT}{$question} {$this->CLI_DIM}[{$yes}/{$no}]{$this->CLI_RESET} ");
        $input = strtolower(trim(fgets(STDIN)));
        if ($input === '') return $default;
        return in_array($input, ['y', 'yes']);
    }

    // ─── Table helper ────────────────────────

    /**
     * Render automatic table with alignment & color.
     *
     * @param array $header  ['Column 1', 'Column 2']
     * @param array $rows    [['value1', 'value2'], [[text, color], [text, color]]]
     * @param array $options ['indent' => 2, 'separator' => true]
     */
    protected function table(array $header, array $rows, array $options = []): void
    {
        $indent = $options['indent'] ?? 2;
        $separator = $options['separator'] ?? true;
        $indentStr = str_repeat(' ', $indent);

        // Hitung lebar kolom
        $colWidths = [];
        foreach ($header as $i => $h) {
            $colWidths[$i] = $this->strlenAnsi($h);
        }

        foreach ($rows as $row) {
            foreach ($row as $i => $cell) {
                $text = is_array($cell) ? $cell[0] : (string) $cell;
                $len = $this->strlenAnsi($text);
                if ($len > ($colWidths[$i] ?? 0)) {
                    $colWidths[$i] = $len;
                }
            }
        }

        // Render header
        $headerCells = [];
        foreach ($header as $i => $h) {
            $headerCells[] = $this->padAnsi(
                "{$this->CLI_EMERALD}{$this->CLI_BOLD}{$h}{$this->CLI_RESET}",
                $colWidths[$i]
            );
        }
        $this->line($indentStr . implode('  ', $headerCells));

        // Separator
        if ($separator) {
            $sepParts = [];
            foreach ($colWidths as $w) {
                $sepParts[] = str_repeat('─', $w);
            }
            $this->line($indentStr . "{$this->CLI_SLATE}" . implode('  ', $sepParts) . "{$this->CLI_RESET}");
        }

        // Render rows
        foreach ($rows as $row) {
            $rowCells = [];
            foreach ($row as $i => $cell) {
                if (is_array($cell)) {
                    $text = $cell[0];
                    $color = $cell[1] ?? null;
                    if ($color !== null && !str_contains($text, "\033[")) {
                        $wrapped = "{$color}{$text}{$this->CLI_RESET}";
                    } else {
                        $wrapped = $text;
                    }
                } else {
                    $wrapped = (string) $cell;
                }
                $rowCells[] = $this->padAnsi($wrapped, $colWidths[$i] ?? 0);
            }
            $this->line($indentStr . implode('  ', $rowCells));
        }

        $this->line('');
    }

    /**
     * Compute string length after stripping ANSI codes.
     */
    protected function strlenAnsi(string $text): int
    {
        return strlen($this->stripAnsi($text));
    }

    /**
     * Pad string accounting for ANSI codes.
     */
    protected function padAnsi(string $text, int $width): string
    {
        $clean = $this->stripAnsi($text);
        $padding = max(0, $width - strlen($clean));
        return $text . str_repeat(' ', $padding);
    }

    /**
     * Remove all ANSI escape codes from string.
     */
    protected function stripAnsi(string $text): string
    {
        return preg_replace('/\033\[[0-9;]*m/', '', $text);
    }

    // ─── Path helpers ────────────────────────

    protected function basePath(string $path = ''): string
    {
        return $this->app->basePath($path);
    }

    protected function appPath(string $path = ''): string
    {
        return $this->app->appPath($path);
    }

    protected function resourcePath(string $path = ''): string
    {
        return $this->app->resourcePath($path);
    }

    protected function storagePath(string $path = ''): string
    {
        return $this->app->storagePath($path);
    }
}
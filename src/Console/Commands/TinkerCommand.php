<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;

class TinkerCommand extends BaseCommand
{
    protected string $signature = 'tinker';
    protected string $description = 'Open PHP interactive shell (REPL) or run a snippet via --exec="..."';

    protected array $evalScope = [];

    public function execute(Input $input): int
    {
        $version = Application::VERSION;
        $noFormat = $input->hasOption('no-format');

        $M = $this->CLI_MINT ?? "\033[36;1m";
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        $this->line('');
        $this->line("  \033[42;30;1m MOVA TINKER \033[0m {$M}v{$version}{$R}  {$D}interactive REPL shell{$R}");
        $this->line('');
        $this->line("  {$S}➜{$R}  {$S}Usage:{$R}      Type a PHP expression or code to execute.");
        $this->line("  {$S}➜{$R}  {$S}Example:{$R}    {$W}cache('k');{$R}  {$W}auth()->check();{$R}  {$W}tenant()->switchTo('acme');{$R}");
        $this->line("  {$S}➜{$R}  {$S}One-shot:{$R}   {$W}php verse tinker --exec=\"cache('k');\"{$R}");
        $this->line("  {$S}➜{$R}  {$S}Exit:{$R}       Type {$W}exit{$R} or press {$W}Ctrl+C{$R} to quit.");
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line('');

        $app = $this->app;

        // One-shot mode: evaluate a snippet without entering the REPL.
        // Example: php verse tinker --exec="cache('k');"
        $exec = $input->option('exec');
        if (is_string($exec) && trim($exec) !== '') {
            $this->evalScope = array_merge($this->evalScope, [
                'app' => $app,
                'db' => $this->resolveService($app, 'db'),
                'session' => $this->resolveService($app, 'session'),
            ]);

            // Bare exit/quit is a no-op here, not code to evaluate.
            if (!in_array(strtolower(trim($exec)), ['exit', 'quit', 'exit()'], true)) {
                $this->evaluateBuffer($exec, $noFormat);
            }
            $this->line('');

            return 0;
        }

        // PsySH cannot reliably read piped STDIN (it silently exits without
        // evaluating anything, notably on Windows). Route piped input to the
        // built-in evaluator, which reads plain fgets() lines correctly.
        $interactive = $this->stdinIsInteractive();

        if ($interactive && class_exists(\Psy\Shell::class)) {
            $config = new \Psy\Configuration([
                'updateCheck' => 'never',
                'startupMessage' => sprintf(
                    "  {$D}Helpers available:{$R} {$M}\$app{$R}, {$M}db(){$R}, {$M}session(){$R}, {$M}cache(){$R}, {$M}tenant(){$R}, {$M}auth(){$R}\n"
                ),
            ]);
            // Plain prompt on Windows: ANSI-colored prompts misalign
            // readline cursor tracking on Windows terminals, leaving
            // ever-growing trailing whitespace after each line.
            $config->setPrompt(PHP_OS_FAMILY === 'Windows' ? 'mova > ' : "  {$M}mova{$R} {$S}>{$R} ");
            $shell = new \Psy\Shell($config);
            $shell->setScopeVariables([
                'app'     => $app,
                'session' => $this->resolveService($app, 'session'),
                'db'      => $this->resolveService($app, 'db'),
            ]);
            $shell->run();
            $this->line('');
            $this->line("  {$S}Goodbye!{$R}");
            return 0;
        }

        if (!class_exists(\Psy\Shell::class)) {
            $this->line("  {$S}[!] PsySH not installed. Using built-in fallback shell.{$R}");
            $this->line("  {$D}    Tip: Run 'composer require --dev psy/psysh' for full REPL features.{$R}");
            $this->line('');
        }

        // Seed the eval scope so the fallback shell exposes the same
        // variables as the PsySH branch ($app, $db, $session).
        $this->evalScope = array_merge($this->evalScope, [
            'app' => $app,
            'db' => $this->resolveService($app, 'db'),
            'session' => $this->resolveService($app, 'session'),
        ]);

        // Suppress prompts for piped input so scripted output stays clean.
        $showPrompt = $interactive;

        // Plain prompts on Windows for the same readline-width reason as above.
        $plainPrompt = PHP_OS_FAMILY === 'Windows';
        $promptMain = $plainPrompt ? 'mova > ' : "  \033[32;1mmova\033[0m \033[90m>\033[0m ";
        $promptMore = $plainPrompt ? '.... ' : "  \033[90m...\033[0m ";

        $buffer = '';
        $isMultiline = false;

        while (true) {
            if ($showPrompt && $isMultiline) {
                fwrite(STDOUT, $promptMore);
            } elseif ($showPrompt) {
                fwrite(STDOUT, $promptMain);
            }

            $raw = fgets(STDIN);

            if ($raw === false) {
                if (trim($buffer) !== '') {
                    $this->evaluateBuffer($buffer, $noFormat);
                }
                break;
            }

            $line = trim($raw);

            if ($line === 'exit' || $line === 'quit' || $line === 'exit()') {
                break;
            }

            if (empty($line) && !$isMultiline) {
                continue;
            }

            $buffer .= ($buffer !== '' ? "\n" : '') . $line;
            $openDepth = $this->countOpenDelimiters($buffer);

            if ($openDepth > 0) {
                $isMultiline = true;
                continue;
            }

            $isMultiline = false;
            $this->evaluateBuffer($buffer, $noFormat);
            $buffer = '';
            $this->line('');
        }

        $this->line("  {$S}Goodbye!{$R}");
        return 0;
    }

    /**
     * Evaluate PHP code buffer with variable scope isolation & persistence.
     */
    private function evaluateBuffer(string $code, bool $noFormat): void
    {
        $code = trim($code);
        if ($code === '') return;

        // 1. Ignore if buffer contains only comments
        $codeWithoutComments = preg_replace(
            [
                '/\/\/.*$/m',
                '/#.*$/m',
                '/\/\*.*?\*\//s',
            ],
            '',
            $code
        );

        if (trim($codeWithoutComments) === '') {
            return;
        }

        // 2. Detect single expression before adding semicolon
        $cleanCode = rtrim(trim($codeWithoutComments), ';');
        $isExpression = !str_contains($cleanCode, ';') &&
            !preg_match('/^(echo|print|var_dump|if|for|foreach|while|class|interface|trait|function|return)\b/', $cleanCode);

        // 3. Add newline before semicolon so trailing-line comment is not swallowed
        if (!str_ends_with($code, ';') && !str_ends_with($code, '}')) {
            $code .= "\n;";
        }

        try {
            extract($this->evalScope);

            $evalCode = $isExpression ? 'return ' . $code : $code;
            $result = eval($evalCode);

            $this->evalScope = get_defined_vars();

            unset(
                $this->evalScope['code'],
                $this->evalScope['codeWithoutComments'],
                $this->evalScope['cleanCode'],
                $this->evalScope['isExpression'],
                $this->evalScope['evalCode'],
                $this->evalScope['noFormat'],
                $this->evalScope['result'],
                $this->evalScope['this']
            );

            // Always render, including null — silence looks like failure.
            if ($noFormat) {
                echo '  ' . (is_string($result) ? $result : json_encode($result)) . "\n";
            } else {
                $this->renderResult($result);
            }
        } catch (\Throwable $e) {
            $this->line("  \033[41;37;1m ERROR \033[0m \033[31m" . $e->getMessage() . "\033[0m");
        }
    }

    private function countOpenDelimiters(string $code): int
    {
        $masked = preg_replace(
            [
                '/"(?:[^"\\\\]|\\\\.)*"/s',
                "/'(?:[^'\\\\]|\\\\.)*'/s",
                '/\/\/.*$/m',
                '/#.*$/m',
                '/\/\*.*?\*\//s',
            ],
            '',
            $code
        );

        $open = 0;
        $open += substr_count($masked, '(') - substr_count($masked, ')');
        $open += substr_count($masked, '[') - substr_count($masked, ']');
        $open += substr_count($masked, '{') - substr_count($masked, '}');

        return max(0, $open);
    }

    private function resolveService(object $app, string $abstract): mixed
    {
        try {
            return method_exists($app, 'make') ? $app->make($abstract) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Detect whether STDIN is an interactive terminal.
     *
     * Piped or redirected input (scripts, `echo ... | php verse tinker`)
     * must use the built-in evaluator instead of PsySH.
     */
    private function stdinIsInteractive(): bool
    {
        if (!\defined('STDIN')) {
            return true;
        }

        if (function_exists('stream_isatty')) {
            $result = @stream_isatty(STDIN);
            if (is_bool($result)) {
                return $result;
            }
        }

        if (function_exists('posix_isatty')) {
            $result = @posix_isatty(STDIN);
            if (is_bool($result)) {
                return $result;
            }
        }

        return true;
    }

    private function renderResult(mixed $result): void
    {
        $type = gettype($result);
        if (is_object($result)) {
            $type = get_class($result);
        }

        $typeBadge = "\033[90m// " . (is_object($result) ? $type : strtolower($type)) . "\033[0m";

        if (is_bool($result)) {
            $output = $result ? "\033[32;1mtrue\033[0m" : "\033[31;1mfalse\033[0m";
        } elseif (is_null($result)) {
            $output = "\033[33;1mnull\033[0m";
        } elseif (is_scalar($result)) {
            $output = "\033[36m" . var_export($result, true) . "\033[0m";
        } else {
            $output = "\033[37m" . trim(print_r($result, true)) . "\033[0m";
        }

        echo "  = {$output} {$typeBadge}\n";
    }
}
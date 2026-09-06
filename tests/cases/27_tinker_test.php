<?php

/**
 * Case: Tinker — piped stdin evaluation & fallback shell.
 *
 * Regression coverage for piped STDIN being silently ignored: when input
 * is not a TTY, tinker must evaluate it via the built-in evaluator.
 */

use Mova\Console\Commands\TinkerCommand;
use Mova\Database\Blueprint;
use Mova\Database\QueryBuilder;
use Mova\Database\Schema;
use Mova\Tests\Runner;

$app = app_boot(false);

/**
 * Run `php verse tinker` with piped stdin. Returns [exitCode, output].
 */
function tinker_pipe(string $input): array
{
    $cmd = 'php ' . escapeshellarg(base_path('verse')) . ' tinker';
    $proc = proc_open(
        $cmd,
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        base_path()
    );

    if (!is_resource($proc)) {
        throw new \RuntimeException('Cannot start tinker subprocess.');
    }

    fwrite($pipes[0], $input);
    fclose($pipes[0]);

    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($proc);

    return [$exit, $output];
}

/**
 * Run `php verse tinker --exec="<code>"` and return [exitCode, output].
 */
function tinker_exec(string $code): array
{
    $cmd = 'php ' . escapeshellarg(base_path('verse')) . ' tinker --exec=' . escapeshellarg($code);
    $proc = proc_open(
        $cmd,
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        base_path()
    );

    if (!is_resource($proc)) {
        throw new \RuntimeException('Cannot start tinker subprocess.');
    }

    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($proc);

    return [$exit, $output];
}

return [
    'exec mode evaluates snippet without REPL' => function () {
        [$exit, $out] = tinker_exec('40+2;');
        Runner::assertSame(0, $exit);
        Runner::assertStringContains("= \033[36m42\033[0m", $out);
        Runner::assertStringContains('// integer', $out);
    },

    'exec mode renders null instead of silence' => function () {
        [$exit, $out] = tinker_exec("cache('tinker_null_probe_xyz');");
        Runner::assertSame(0, $exit);
        Runner::assertStringContains('// null', $out);
    },

    'exec mode surfaces errors with exit 0' => function () {
        [$exit, $out] = tinker_exec('undefined_fn_xyz();');
        Runner::assertSame(0, $exit);
        Runner::assertStringContains('ERROR', $out);
    },

    'exec mode reaches framework helpers' => function () {
        [$exit, $out] = tinker_exec('tenant_prefix();');
        Runner::assertSame(0, $exit);
        Runner::assertStringContains('tenant_', $out);
    },

    'exec mode inserts a row into the database' => function () use ($app) {
        $conn = db_connection();
        Schema::setConnection($conn);
        Schema::dropIfExists('tinker_probe');
        Schema::create('tinker_probe', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });

        [$exit, $out] = tinker_exec("db()->insert('INSERT INTO tinker_probe (name) VALUES (?)', ['cli-row']);");
        Runner::assertSame(0, $exit);
        Runner::assertStringNotContains('ERROR', $out);

        $rows = (new QueryBuilder($conn, 'tinker_probe'))->where('name', '=', 'cli-row')->get();
        Runner::assertCount(1, $rows);

        Schema::dropIfExists('tinker_probe');
    },

    'piped stdin evaluates expressions' => function () {
        [$exit, $out] = tinker_pipe("40+2;\nexit\n");
        Runner::assertSame(0, $exit);
        Runner::assertStringContains("= \033[36m42\033[0m", $out);
        Runner::assertStringContains('// integer', $out);
        Runner::assertStringContains('Goodbye!', $out);
    },

    'piped framework helpers work' => function () {
        [$exit, $out] = tinker_pipe("cache()->put('t27', 'v27', 60);\ncache('t27');\ncache()->forget('t27');\nexit\n");
        Runner::assertSame(0, $exit);
        Runner::assertStringContains("'v27'", $out);
    },

    'piped scope exposes $app' => function () {
        [$exit, $out] = tinker_pipe("\$app instanceof Mova\\Application;\nexit\n");
        Runner::assertSame(0, $exit);
        Runner::assertStringContains('true', $out);
    },

    'piped errors render badge without killing shell' => function () {
        [$exit, $out] = tinker_pipe("undefined_fn_xyz();\n1+2;\nexit\n");
        Runner::assertSame(0, $exit);
        Runner::assertStringContains('ERROR', $out);
        Runner::assertStringContains("= \033[36m3\033[0m", $out);
    },

    'piped comment-only input is silently ignored' => function () {
        [$exit, $out] = tinker_pipe("# just a comment\nexit\n");
        Runner::assertSame(0, $exit);
        Runner::assertStringNotContains('ERROR', $out);
    },

    'countOpenDelimiters tracks nesting, ignores strings/comments' => function () use ($app) {
        $cmd = new TinkerCommand($app);
        $method = new ReflectionMethod($cmd, 'countOpenDelimiters');

        Runner::assertSame(0, $method->invoke($cmd, '1+1;'));
        Runner::assertSame(1, $method->invoke($cmd, 'function foo() {'));
        Runner::assertSame(0, $method->invoke($cmd, 'echo "# not a comment";'));
        Runner::assertSame(0, $method->invoke($cmd, '// ( unbalanced'));
        Runner::assertSame(1, $method->invoke($cmd, 'if (true) { echo [1, 2];'));
    },
];

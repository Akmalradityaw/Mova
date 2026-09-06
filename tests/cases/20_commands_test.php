<?php

/**
 * Case: CLI Commands & Stub
 *
 * Tests commands via subprocess php verse (capture output + exit code)
 * + Stub::render placeholder. Generator commands create real files which
 * are cleaned up afterwards.
 */

use Mova\Console\Stub;
use Mova\Tests\Runner;

$app = app_boot(false);

/**
 * Run `php verse <args>` and return [exitCode, output].
 */
function verse_cli(string $args): array
{
    $cmd = 'php ' . escapeshellarg(base_path('verse')) . ' ' . $args . ' 2>&1';
    $output = shell_exec($cmd);
    // shell_exec does not give exit code → run via proc for exit code
    $proc = proc_open(
        'php ' . escapeshellarg(base_path('verse')) . ' ' . $args . ' 2>&1',
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes
    );
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($proc);
    return [$exit, $stdout . $stderr];
}

return [
    'Stub::render replaces placeholder {{ x }}' => function () {
        $stub = new Stub();
        $content = $stub->render('model', ['namespace' => 'App\\Entities', 'class' => 'Widget', 'table' => 'widgets']);
        Runner::assertStringContains('namespace App\\Entities;', $content);
        Runner::assertStringContains('class Widget', $content);
        Runner::assertStringContains("protected string \$table = 'widgets';", $content);
    },

    'Stub::render unknown stub throws' => function () {
        Runner::assertThrows(\RuntimeException::class, function () {
            (new Stub())->render('tidak.ada');
        });
    },

    'Stub::generate writes file + creates dir' => function () {
        $target = storage_path('test-tmp/stub-gen/Sub/Thing.php');
        recursive_rmdir(storage_path('test-tmp/stub-gen'));
        (new Stub())->generate('model', $target, ['namespace' => 'App\\Entities\\Sub', 'class' => 'Thing', 'table' => 'things']);
        Runner::assertFileExists($target);
        Runner::assertStringContains('class Thing', file_get_contents($target));
        recursive_rmdir(storage_path('test-tmp/stub-gen'));
    },

    'command version -> exit 0, output v1.0.0' => function () {
        [$exit, $out] = verse_cli('version');
        Runner::assertSame(0, $exit, 'version exit code');
        Runner::assertStringContains('1.0.0', $out);
        Runner::assertStringContains('MOVA FRAMEWORK', $out);
    },

    'command list -> exit 0, contains core commands' => function () {
        [$exit, $out] = verse_cli('list');
        Runner::assertSame(0, $exit);
        foreach (['make:controller', 'make:model', 'migrate', 'route:list', 'tinker', 'key:generate', 'cache:clear', 'optimize'] as $cmdName) {
            Runner::assertStringContains($cmdName, $out, "list must include {$cmdName}");
        }
    },

    'command welcome -> exit 0' => function () {
        [$exit, $out] = verse_cli('welcome');
        Runner::assertSame(0, $exit);
        Runner::assertStringContains('MOVA', $out);
    },

    'command help <cmd> -> command description' => function () {
        [$exit, $out] = verse_cli('help version');
        Runner::assertSame(0, $exit);
        Runner::assertStringContains('version', $out);
    },

    'unknown command -> exit 1' => function () {
        [$exit, $out] = verse_cli('perintah-tidak-ada-xyz');
        Runner::assertSame(1, $exit);
        Runner::assertStringContains('not found', $out);
    },

    'command route:list -> shows route' => function () {
        [$exit, $out] = verse_cli('route:list');
        Runner::assertSame(0, $exit);
        Runner::assertStringContains('home', $out);  // route named home exists in routes/web.php
        Runner::assertStringContains('GET', $out);
    },

    'command make:model TestScaffoldModel -> file created' => function () {
        $entityFile = app_path('Entities/TestScaffoldModel.php');
        @unlink($entityFile);

        [$exit, $out] = verse_cli('make:model TestScaffoldModel');
        Runner::assertSame(0, $exit, 'make:model exit code: ' . $out);
        Runner::assertFileExists($entityFile);
        Runner::assertStringContains('TestScaffoldModel', file_get_contents($entityFile));

        @unlink($entityFile);
    },

    'command make:model -f TestScaffoldModel -> factory created' => function () {
        $entityFile = app_path('Entities/TestScaffoldModel.php');
        $factoryFile = base_path('database/factories/TestScaffoldModelFactory.php');
        @unlink($entityFile);
        @unlink($factoryFile);

        [$exit, $out] = verse_cli('make:model TestScaffoldModel -f');
        Runner::assertSame(0, $exit, 'make:model -f exit code: ' . $out);
        Runner::assertFileExists($factoryFile);
        $content = file_get_contents($factoryFile);
        Runner::assertStringContains('Database\\Factories', $content);
        Runner::assertStringContains('App\\Entities\\TestScaffoldModel', $content);

        @unlink($entityFile);
        @unlink($factoryFile);
    },

    'command make:controller TestScaffoldController -> file created' => function () {
        $file = app_path('Http/Controllers/TestScaffoldController.php');
        @unlink($file);

        [$exit, $out] = verse_cli('make:controller TestScaffoldController');
        Runner::assertSame(0, $exit, 'make:controller exit: ' . $out);
        Runner::assertFileExists($file);
        Runner::assertStringContains('TestScaffoldController', file_get_contents($file));

        @unlink($file);
    },

    'command make:middleware TestScaffoldMiddleware -> implements Middleware' => function () {
        $file = app_path('Http/Middleware/TestScaffoldMiddleware.php');
        @unlink($file);

        [$exit, $out] = verse_cli('make:middleware TestScaffoldMiddleware');
        Runner::assertSame(0, $exit, 'make:middleware exit: ' . $out);
        Runner::assertFileExists($file);
        Runner::assertStringContains('implements Middleware', file_get_contents($file));

        @unlink($file);
    },

    'command make:event TestScaffoldEvent -> payload parent::__construct' => function () {
        $file = app_path('Domain/Events/TestScaffoldEvent.php');
        @unlink($file);

        [$exit, $out] = verse_cli('make:event TestScaffoldEvent');
        Runner::assertSame(0, $exit, 'make:event exit: ' . $out);
        Runner::assertFileExists($file);
        Runner::assertStringContains('parent::__construct($payload)', file_get_contents($file));

        @unlink($file);
    },

    'command cache:clear -> exit 0' => function () {
        [$exit, $out] = verse_cli('cache:clear');
        Runner::assertSame(0, $exit);
        Runner::assertStringContains('SUCCESS', $out);
    },

    'command key:generate does not corrupt .env (exit 0)' => function () {
        $envPath = base_path('.env');
        $backup = file_get_contents($envPath);

        [$exit, $out] = verse_cli('key:generate');
        Runner::assertSame(0, $exit, 'key:generate exit: ' . $out);

        // Restore the original .env
        file_put_contents($envPath, $backup);
    },

    'command optimize -> exit 0' => function () {
        [$exit, $out] = verse_cli('optimize');
        Runner::assertSame(0, $exit);
    },

    'make:view TestScaffoldView -> .glass file created' => function () {
        $file = resource_path('views/TestScaffoldView.glass.php');
        @unlink($file);

        [$exit, $out] = verse_cli('make:view TestScaffoldView');
        Runner::assertSame(0, $exit, 'make:view exit: ' . $out);
        Runner::assertFileExists($file);

        @unlink($file);
    },
];

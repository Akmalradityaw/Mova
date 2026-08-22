<?php

/**
 * Case: Logger
 *
 * Tests Logger writing log file with format
 * [timestamp] LEVEL: message {"context"}, auto-mkdir, append, all levels.
 */

use Mova\Support\Log\Logger;
use Mova\Tests\Runner;

$app = app_boot(false);

return [
    'info() writes mova-{date}.log log file' => function () {
        $path = storage_path('test-tmp/log');
        recursive_rmdir($path);
        $logger = new Logger($path);
        $logger->info('Hello MOVA');

        $file = $path . '/mova-' . date('Y-m-d') . '.log';
        Runner::assertFileExists($file);
        $content = file_get_contents($file);
        Runner::assertStringContains('INFO: Hello MOVA', $content);
        Runner::assertTrue(str_starts_with($content, '['), 'must start with timestamp');

        recursive_rmdir($path);
    },

    'error() writes ERROR level' => function () {
        $path = storage_path('test-tmp/log');
        recursive_rmdir($path);
        $logger = new Logger($path);
        $logger->error('Breakage');

        $content = file_get_contents($path . '/mova-' . date('Y-m-d') . '.log');
        Runner::assertStringContains('ERROR: Breakage', $content);

        recursive_rmdir($path);
    },

    'context JSON is appended' => function () {
        $path = storage_path('test-tmp/log');
        recursive_rmdir($path);
        $logger = new Logger($path);
        $logger->info('With context', ['user_id' => 7, 'action' => 'login']);

        $content = file_get_contents($path . '/mova-' . date('Y-m-d') . '.log');
        Runner::assertStringContains('{"user_id":7,"action":"login"}', $content);

        recursive_rmdir($path);
    },

    'all levels available' => function () {
        $path = storage_path('test-tmp/log');
        recursive_rmdir($path);
        $logger = new Logger($path);

        $logger->emergency('em');
        $logger->alert('al');
        $logger->critical('cr');
        $logger->warning('wa');
        $logger->notice('no');
        $logger->debug('de');

        $content = file_get_contents($path . '/mova-' . date('Y-m-d') . '.log');
        foreach (['EMERGENCY: em', 'ALERT: al', 'CRITICAL: cr', 'WARNING: wa', 'NOTICE: no', 'DEBUG: de'] as $needle) {
            Runner::assertStringContains($needle, $content);
        }

        recursive_rmdir($path);
    },

    'append adds new line (not overwrite)' => function () {
        $path = storage_path('test-tmp/log');
        recursive_rmdir($path);
        $logger = new Logger($path);
        $logger->info('Line-1');
        $logger->info('Line-2');

        $content = file_get_contents($path . '/mova-' . date('Y-m-d') . '.log');
        Runner::assertStringContains('Line-1', $content);
        Runner::assertStringContains('Line-2', $content);
        $lines = array_filter(explode("\n", trim($content)));
        Runner::assertSame(2, count($lines), 'must have 2 log lines');

        recursive_rmdir($path);
    },

    'auto-mkdir log directory' => function () {
        $path = storage_path('test-tmp/log/nested/deep');
        recursive_rmdir(storage_path('test-tmp/log'));
        $logger = new Logger($path);
        $logger->info('Created dirs');
        Runner::assertTrue(is_dir($path));
        Runner::assertFileExists($path . '/mova-' . date('Y-m-d') . '.log');

        recursive_rmdir(storage_path('test-tmp/log'));
    },
];

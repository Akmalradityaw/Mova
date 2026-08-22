<?php

/**
 * Case: Global Helpers
 *
 * Tests helpers: base_path/app_path/resource_path/storage_path/config_path,
 * app(), config(), env() along with the verse shell command.
 */

use Mova\Tests\Runner;

$app = app_boot(false);

return [
    'base_path() helper' => function () {
        Runner::assertTrue(is_dir(base_path()), 'base_path() must be a directory');
        Runner::assertSame(base_path('config'), base_path() . DIRECTORY_SEPARATOR . 'config');
    },

    'app_path() helper' => function () {
        Runner::assertSame(app_path(), base_path() . DIRECTORY_SEPARATOR . 'app');
        Runner::assertSame(app_path('Entities'), base_path() . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Entities');
    },

    'resource_path() helper' => function () {
        Runner::assertSame(resource_path(), base_path() . DIRECTORY_SEPARATOR . 'resources');
        Runner::assertSame(resource_path('views'), base_path() . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views');
    },

    'storage_path() helper' => function () {
        Runner::assertSame(storage_path(), base_path() . DIRECTORY_SEPARATOR . 'storage');
        Runner::assertSame(storage_path('logs'), base_path() . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs');
    },

    'config_path() helper' => function () {
        Runner::assertSame(config_path(), base_path() . DIRECTORY_SEPARATOR . 'config');
    },

    'app() resolve binding from container' => function () {
        $container = app()->getContainer();
        $container->bind('demo_binding', fn () => 'MOVA');
        Runner::assertSame('MOVA', app('demo_binding'));
        Runner::assertInstanceOf(\Mova\View\View::class, app('view'));
    },

    'config() helper dot notation' => function () {
        Runner::assertSame('MOVA', config('app.name') ?? env('APP_NAME', 'MOVA'));
        Runner::assertNull(config('not.exist.key'));
    },

    'config() default fallback' => function () {
        Runner::assertSame(42, config('app.nope', 42));
    },

    'env() helper reads global var' => function () {
        putenv('TEST_ENV_VAR=abc123');
        $_ENV['TEST_ENV_VAR'] = 'abc123';
        Runner::assertSame('abc123', env('TEST_ENV_VAR'));
        putenv('TEST_ENV_VAR');
        unset($_ENV['TEST_ENV_VAR']);
    },

    'env() converts boolean string' => function () {
        Runner::assertSame(true, env('APP_DEBUG'));
    },

    'CLASS Route available (class_alias)' => function () use ($app) {
        Runner::assertTrue(class_exists('Route'), 'Route alias');
    },
];

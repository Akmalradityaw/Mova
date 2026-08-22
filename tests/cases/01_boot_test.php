<?php

/**
 * Case: Booting & Container
 *
 * Tests Application::VERSION, singleton instance, container bind/resolve,
 * config() and env() loading.
 */

use Mova\Application;
use Mova\Container\Container;
use Mova\Tests\Runner;

$app = app_boot(false);

return [
    'Application VERSION = 0.9.0' => function () {
        Runner::assertSame('0.9.0', Application::VERSION);
    },

    'getInstance() returns Application' => function () {
        Runner::assertInstanceOf(Application::class, Application::getInstance());
    },

    'app() helper without arguments = instance' => function () {
        Runner::assertInstanceOf(Application::class, app());
    },

    'getContainer() returns Container' => function () use ($app) {
        Runner::assertInstanceOf(Container::class, $app->getContainer());
    },

    'container bind + make closure' => function () use ($app) {
        $container = $app->getContainer();
        $container->bind('test_closure', fn () => 'hello');
        Runner::assertSame('hello', $container->make('test_closure'));
    },

    'container bind string to class (auto-resolve)' => function () use ($app) {
        $container = $app->getContainer();
        $container->bind('test_container', Container::class);
        Runner::assertInstanceOf(Container::class, $container->make('test_container'));
    },

    'container instance singleton' => function () use ($app) {
        $container = $app->getContainer();
        $container->instance('test_instance', new stdClass());
        $a = $container->make('test_instance');
        $b = $container->make('test_instance');
        Runner::assertSame($a, $b);
    },

    'config() reads config/database.php' => function () use ($app) {
        $driver = $app->config('database.default');
        Runner::assertSame(env('DB_CONNECTION', 'mysql'), $driver);
        Runner::assertSame('mysql', $driver);
    },

    'config() dot-notation returns default if not present' => function () use ($app) {
        Runner::assertSame('fallback', $app->config('database.tidak.ada', 'fallback'));
        Runner::assertNull($app->config('tidak.ada'));
    },

    'env() reads .env and converts types' => function () {
        Runner::assertSame('MOVA', env('APP_NAME'));
        Runner::assertSame('local', env('APP_ENV'));
        Runner::assertSame(true, env('APP_DEBUG'));
        Runner::assertSame('default', env('TIDAK_ADA', 'default'));
        Runner::assertNull(env('TIDAK_ADA_LAGI'));
    },

    'loadEnvironment populates $_ENV' => function () {
        Runner::assertSame('MOVA', $_ENV['APP_NAME'] ?? null);
    },

    'basePath/appPath/resourcePath/storagePath relative' => function () use ($app) {
        $base = $app->basePath();
        Runner::assertTrue(is_dir($base), 'basePath must be a directory');
        Runner::assertSame($base . DIRECTORY_SEPARATOR . 'app', $app->appPath());
        Runner::assertSame($base . DIRECTORY_SEPARATOR . 'resources', $app->resourcePath());
        Runner::assertSame($base . DIRECTORY_SEPARATOR . 'storage', $app->storagePath());
    },

    'path helpers join with argument' => function () use ($app) {
        Runner::assertSame(
            $app->basePath() . DIRECTORY_SEPARATOR . 'config',
            $app->basePath('config')
        );
        Runner::assertSame(
            $app->appPath() . DIRECTORY_SEPARATOR . 'Entities',
            $app->appPath('Entities')
        );
    },

    'registerProvider only once (dedupe)' => function () use ($app) {
        $providers = (new ReflectionProperty(Application::class, 'providers'));
        $providers->setAccessible(true);
        $count = count($providers->getValue($app));
        Runner::assertSame($count, count($providers->getValue($app)));

        // Re-register the same provider — does not add
        $app->registerProvider(\Mova\Providers\SessionServiceProvider::class);
        Runner::assertSame($count, count($providers->getValue($app)));
    },
];

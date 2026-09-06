<?php

/**
 * MOVA Framework - Application Bootstrap
 *
 * File ini terletak di: <root>/bootstrap/app.php
 * Root project: dirname(__DIR__)
 */

use Mova\Application;
use Mova\Container\Container;

// ─── Container ─────────────────────────────
$container = new Container();

// Bind kernel
$container->bind(
    \Mova\Console\Kernel::class,
    \App\Console\Kernel::class
);

// ─── Application ───────────────────────────
$app = new Application($container);

// Load .env
$envPath = $app->basePath('.env');
if (file_exists($envPath)) {
    $app->loadEnvironment($envPath);
}

// Load config
$configPath = $app->basePath('config');
if (is_dir($configPath)) {
    $app->loadConfig($configPath);
}

// Register service providers (guarded with class_exists)
$providers = [
    \Mova\Providers\DatabaseServiceProvider::class,
    \Mova\Providers\SessionServiceProvider::class,
    \Mova\Providers\AuthServiceProvider::class,
    \Mova\Providers\EventServiceProvider::class,
    \Mova\Providers\QueueServiceProvider::class,
    \Mova\Providers\StorageServiceProvider::class,
    \Mova\Providers\CacheServiceProvider::class,
    \Mova\Providers\TenantServiceProvider::class,
    \Mova\Providers\ViewServiceProvider::class,
    \Mova\Providers\RouteServiceProvider::class,
];

foreach ($providers as $provider) {
    if (class_exists($provider)) {
        $app->registerProvider($provider);
    }
}

// Bind logger
$container->instance('logger', new \Mova\Support\Log\Logger(
    $app->storagePath('logs')
));

// Load routes
if (!class_exists('Route', false)) {
    class_alias(\Mova\Routing\Route::class, 'Route');
}

$routesPath = $app->basePath('routes/web.php');
if (file_exists($routesPath)) {
    require $routesPath;
}

return $app;
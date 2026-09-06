<?php

/**
 * MOVA Framework - Test Bootstrap (zero-dependency)
 *
 * Boot the application safely for tests, plus helpers:
 *  - app_boot(): create fresh Application + providers (optionally load routes)
 *  - app_reset(): reset all singletons via Reflection (Router/Application/Schema)
 *  - db_connection(): create MySQL connection from config (for DB tests)
 */

use Mova\Application;
use Mova\Container\Container;
use Mova\Http\Kernel as HttpKernel;
use Mova\Routing\Router;
use Mova\View\View;

if (!function_exists('app_boot')) {
    function app_boot(bool $loadRoutes = true): Application
    {
        app_reset();

        $container = new Container();
        $container->bind(\Mova\Console\Kernel::class, \App\Console\Kernel::class);

        $app = new Application($container);

        $app->loadEnvironment($app->basePath('.env'));
        $app->loadConfig($app->basePath('config'));

        $providers = [
            \Mova\Providers\DatabaseServiceProvider::class,
            \Mova\Providers\SessionServiceProvider::class,
            \Mova\Providers\AuthServiceProvider::class,
            \Mova\Providers\EventServiceProvider::class,
            \Mova\Providers\QueueServiceProvider::class,
            \Mova\Providers\StorageServiceProvider::class,
            \Mova\Providers\CacheServiceProvider::class,
            \Mova\Providers\TenantServiceProvider::class,
        ];

        foreach ($providers as $provider) {
            if (class_exists($provider)) {
                $app->registerProvider($provider);
            }
        }

        $container->instance('logger', new \Mova\Support\Log\Logger($app->storagePath('logs')));

        // View
        $view = new View($app->resourcePath('views'));
        $container->instance('view', $view);

        // Router + HTTP Kernel (like public/index.php)
        if (!class_exists('Route', false)) {
            class_alias(\Mova\Routing\Route::class, 'Route');
        }

        if ($loadRoutes) {
            $router = Router::getInstance();
            $kernel = new HttpKernel($container);
            $router->setKernel($kernel);
            $container->instance('router', $router);

            $routesPath = $app->basePath('routes/web.php');
            if (file_exists($routesPath)) {
                require $routesPath;
            }
        }

        return $app;
    }
}

if (!function_exists('app_reset')) {
    function app_reset(): void
    {
        foreach ([
            Router::class => 'instance',
            Application::class => 'instance',
            \Mova\Database\Schema::class => 'connection',
            \Mova\Auth\AuthManager::class => '__none__',
        ] as $class => $prop) {
            if ($prop === '__none__') {
                continue;
            }
            try {
                $ref = new ReflectionProperty($class, $prop);
                $ref->setValue(null, null);
            } catch (\Throwable $e) {
                // Ignore — property may not exist in some versions
            }
        }

        // Clear static $commands in Console Kernel? New Kernel instance per app_boot.
        \Mova\Http\Session\Session::class; // no-op, just to ensure autoload
    }
}

if (!function_exists('db_connection')) {
    /**
     * Create the MySQL connection from config('database.connections.<default>').
     */
    function db_connection(): \Mova\Database\Connection
    {
        $app = app();
        $name = $app->config('database.default', 'mysql');
        $config = $app->config('database.connections.' . $name);

        if (!is_array($config)) {
            throw new \RuntimeException("Database connection [{$name}] is not configured.");
        }

        return new \Mova\Database\Connection($config);
    }
}

if (!function_exists('db_mysql_config')) {
    /**
     * MySQL config for a direct connection (root/no-pass) from .env.
     */
    function db_mysql_config(): array
    {
        return [
            'driver'   => 'mysql',
            'host'     => env('DB_HOST', '127.0.0.1'),
            'port'     => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'mova_db'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset'  => 'utf8mb4',
        ];
    }
}

if (!function_exists('recursive_rmdir')) {
    function recursive_rmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = glob($dir . '/*');
        foreach ($items as $item) {
            if (is_dir($item)) {
                recursive_rmdir($item);
            } else {
                @unlink($item);
            }
        }
        @rmdir($dir);
    }
}

if (!function_exists('router_reset')) {
    /**
     * Reset Router singleton + HTTP kernel binding (without rebooting the application).
     */
    function router_reset(): void
    {
        try {
            $ref = new ReflectionProperty(\Mova\Routing\Router::class, 'instance');
            $ref->setValue(null, null);
        } catch (\Throwable $e) {
            // ignore
        }
    }
}

if (!function_exists('make_request')) {
    /**
     * Create a MOVA Request from method + uri (populate superglobals first).
     */
    function make_request(string $method, string $uri, array $post = [], array $query = [], array $server = []): \Mova\Http\Request
    {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['REQUEST_URI'] = $uri;
        $_SERVER['HTTP_HOST'] = 'localhost';
        $_SERVER['HTTP_REFERER'] = $server['HTTP_REFERER'] ?? '/';
        foreach ($server as $key => $value) {
            $_SERVER[$key] = $value;
        }
        $_POST = $post;
        $_GET = $query;
        $_COOKIE = $server['COOKIE'] ?? [];

        return new \Mova\Http\Request();
    }
}

if (!function_exists('reset_superglobals')) {
    function reset_superglobals(): void
    {
        $_GET = [];
        $_POST = [];
        $_COOKIE = [];
        $_SERVER = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/',
        ];
    }
}
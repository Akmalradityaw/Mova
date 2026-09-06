<?php

/**
 * MOVA Framework - Global Helpers
 */

if (!function_exists('env')) {
    /**
     * Get environment variable with fallback.
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? getenv($key);

        if ($value === false || $value === null) {
            return $default;
        }

        // Convert type
        return match (strtolower((string) $value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            default => $value,
        };
    }
}

if (!function_exists('app')) {
    /**
     * Get application instance or resolve from container.
     */
    function app(?string $abstract = null): mixed
    {
        $app = \Mova\Application::getInstance();

        if ($abstract === null) {
            return $app;
        }

        return $app->make($abstract);
    }
}

if (!function_exists('base_path')) {
    /**
     * Get path relative to project root.
     */
    function base_path(string $path = ''): string
    {
        return app()->basePath($path);
    }
}

if (!function_exists('app_path')) {
    /**
     * Get path relative to app/ directory.
     */
    function app_path(string $path = ''): string
    {
        return app()->appPath($path);
    }
}

if (!function_exists('resource_path')) {
    /**
     * Get path relative to resources/ directory.
     */
    function resource_path(string $path = ''): string
    {
        return app()->resourcePath($path);
    }
}

if (!function_exists('config_path')) {
    /**
     * Get path relative to config/ directory.
     */
    function config_path(string $path = ''): string
    {
        return app()->basePath('config' . ($path ? '/' . $path : ''));
    }
}

if (!function_exists('storage_path')) {
    /**
     * Get path relative to storage/ directory.
     */
    function storage_path(string $path = ''): string
    {
        return app()->storagePath($path);
    }
}

if (!function_exists('auth')) {
    /**
     * Resolve AuthManager or default guard.
     */
    function auth(): \Mova\Auth\AuthManager
    {
        return app('auth');
    }
}

if (!function_exists('config')) {
    /**
     * Get config value with dot notation.
     */
    function config(string $key, mixed $default = null): mixed
    {
        return app()->config($key, $default);
    }
}

if (!function_exists('db')) {
    /**
     * Get default database connection.
     */
    function db(): \Mova\Database\Connection
    {
        return app('db');
    }
}

if (!function_exists('view')) {
    /**
     * Render view .glass.
     */
    function view(string $name, array $data = []): string
    {
        return app()->make('view')->render($name, $data);
    }
}

if (!function_exists('route')) {
    /**
     * Generate URL by route name.
     */
    function route(string $name, array $params = []): string
    {
        return app()->make('router')->route($name, $params);
    }
}

if (!function_exists('session')) {
    /**
     * Get session instance or value from session.
     */
    function session(?string $key = null, mixed $default = null): mixed
    {
        $session = app('session');

        if ($key === null) {
            return $session;
        }

        return $session->get($key, $default);
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Get active CSRF token session.
     */
    function csrf_token(): string
    {
        return session()->token();
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Render hidden CSRF input for form.
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
    }
}

if (!function_exists('event')) {
    /**
     * Dispatch event.
     */
    function event(\Mova\Events\Event $event): array
    {
        return app('events')->dispatch($event);
    }
}

if (!function_exists('storage')) {
    /**
     * Get storage filesystem instance.
     */
    function storage(): \Mova\Storage\Filesystem
    {
        return app('storage');
    }
}

if (!function_exists('queue')) {
    /**
     * Get queue dispatcher.
     */
    function queue(): \Mova\Queue\Dispatcher
    {
        return app('queue');
    }
}

if (!function_exists('cache')) {
    /**
     * Get cache instance or value from cache.
     */
    function cache(?string $key = null, mixed $default = null): mixed
    {
        $cache = app('cache');

        if ($key === null) {
            return $cache;
        }

        return $cache->get($key, $default);
    }
}

if (!function_exists('method_field')) {
    /**
     * Render hidden _method input for HTTP verb spoofing in forms.
     */
    function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . htmlspecialchars(strtoupper($method), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('tenant')) {
    /**
     * Get tenant manager instance.
     */
    function tenant(): \Mova\Database\TenantManager
    {
        return app('tenant');
    }
}

if (!function_exists('tenant_prefix')) {
    /**
     * Key prefix isolating cache/session entries per tenant.
     */
    function tenant_prefix(?string $tenant = null): string
    {
        return tenant()->prefix($tenant);
    }
}
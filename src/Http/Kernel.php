<?php

namespace Mova\Http;

use Mova\Http\Middleware\Stack;
use Mova\Container\Container;

class Kernel
{
    protected Container $container;

    protected array $middleware = [
        \Mova\Http\Middleware\StartSession::class,
        \Mova\Http\Middleware\VerifyCsrfToken::class,
    ];

    protected array $routeMiddleware = [
        'web'   => \App\Http\Middleware\WebMiddleware::class,
        'auth'  => \App\Http\Middleware\AuthMiddleware::class,
        'guest' => \App\Http\Middleware\GuestMiddleware::class,
        'role'  => \App\Http\Middleware\RoleMiddleware::class,
        'can'   => \App\Http\Middleware\PermissionMiddleware::class,
        'tenant' => \App\Http\Middleware\ResolveTenantMiddleware::class,
    ];

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    public function handle(Request $request, callable $core, array $routeMiddleware = []): Response
    {
        $stack = new Stack($this->container);
        $stack->add($this->middleware);

        if (!empty($routeMiddleware)) {
            $stack->add($routeMiddleware);
        }

        return $stack->run($request, $core);
    }

    public function getRouteMiddleware(string $alias): ?string
    {
        return $this->routeMiddleware[$alias] ?? null;
    }

    public function middleware(): array
    {
        return $this->middleware;
    }

    public function addMiddleware(string|array $middleware): void
    {
        $this->middleware = array_merge($this->middleware, (array) $middleware);
    }
}

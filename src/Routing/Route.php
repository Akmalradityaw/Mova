<?php

namespace Mova\Routing;

class Route
{
    protected string $method;
    protected string $uri;
    protected mixed $action;
    protected ?string $name = null;
    protected array $middleware = [];

    public function __construct(string $method, string $uri, mixed $action)
    {
        $this->method = strtoupper($method);
        $this->uri = $uri;
        $this->action = $action;
    }

    public function name(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function middleware(array $middleware): self
    {
        $this->middleware = $middleware;
        return $this;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getAction(): mixed
    {
        return $this->action;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * Check if URI matches this route pattern.
     * Returns matched params or false.
     */
    public function matches(string $method, string $uri): array|false
    {
        if ($this->method !== $method) {
            return false;
        }

        // Convert route pattern to regex
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $this->uri);
        $pattern = '#^' . $pattern . '$#';

        if (preg_match($pattern, $uri, $matches)) {
            // Filter only named params
            return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
        }

        return false;
    }

    // ─── Static helpers ────────────────────

    public static function get(string $uri, mixed $action): self
    {
        return Router::getInstance()->addRoute('GET', $uri, $action);
    }

    public static function post(string $uri, mixed $action): self
    {
        return Router::getInstance()->addRoute('POST', $uri, $action);
    }

    public static function put(string $uri, mixed $action): self
    {
        return Router::getInstance()->addRoute('PUT', $uri, $action);
    }

    public static function delete(string $uri, mixed $action): self
    {
        return Router::getInstance()->addRoute('DELETE', $uri, $action);
    }

    /**
     * Register route for all common HTTP methods.
     */
    public static function has(string $name): bool
    {
        return Router::getInstance()->hasRoute($name);
    }

    public static function any(string $uri, mixed $action): self
    {
        $router = Router::getInstance();
        $registered = null;
        foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'] as $method) {
            $registered = $router->addRoute($method, $uri, $action);
        }
        return $registered ?? $router->addRoute('GET', $uri, $action);
    }

    public static function resource(string $uri, string $controller): void
    {
        $router = Router::getInstance();
        $base = $uri === '/' ? '' : ltrim($uri, '/');

        $router->addRoute('GET', $uri, [$controller, 'index'])->name("{$base}.index");
        $router->addRoute('GET', $uri . '/create', [$controller, 'create'])->name("{$base}.create");
        $router->addRoute('POST', $uri, [$controller, 'store'])->name("{$base}.store");
        $router->addRoute('GET', $uri . '/{id}', [$controller, 'show'])->name("{$base}.show");
        $router->addRoute('GET', $uri . '/{id}/edit', [$controller, 'edit'])->name("{$base}.edit");
        $router->addRoute('PUT', $uri . '/{id}', [$controller, 'update'])->name("{$base}.update");
        $router->addRoute('DELETE', $uri . '/{id}', [$controller, 'destroy'])->name("{$base}.destroy");
    }

    public static function group(array $options, callable $callback): void
    {
        $router = Router::getInstance();
        $router->group($options, $callback);
    }
}
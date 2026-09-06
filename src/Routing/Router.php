<?php

namespace Mova\Routing;

use Mova\Http\Request;
use Mova\Http\Response;
use Mova\Http\Kernel as HttpKernel;

class Router
{
    protected static ?Router $instance = null;
    protected array $routes = [];
    protected array $groupStack = [];
    protected array $namedRoutes = [];
    protected ?HttpKernel $kernel = null;

    public static function getInstance(): Router
    {
        if (!static::$instance) {
            static::$instance = new static();
        }

        return static::$instance;
    }

    public function setKernel(HttpKernel $kernel): void
    {
        $this->kernel = $kernel;
    }

    public function addRoute(string $method, string $uri, mixed $action): Route
    {
        $route = new Route($method, $uri, $action);

        if (!empty($this->groupStack)) {
            $lastGroup = end($this->groupStack);
            if (isset($lastGroup['middleware'])) {
                $route->middleware($lastGroup['middleware']);
            }
        }

        $this->routes[] = $route;

        return $route;
    }

    public function group(array $options, callable $callback): void
    {
        $this->groupStack[] = $options;
        $callback($this);
        array_pop($this->groupStack);
    }

    public function dispatch(Request $request): Response
    {
        // Pre-register all named routes so route() can resolve any name,
        // not only the one matched by the current request.
        foreach ($this->routes as $route) {
            if ($route->getName() && !isset($this->namedRoutes[$route->getName()])) {
                $this->namedRoutes[$route->getName()] = $route->getUri();
            }
        }

        foreach ($this->routes as $route) {
            $params = $route->matches($request->method(), $request->uri());

            if ($params !== false) {
                $request->setParams($params);

                if ($route->getName()) {
                    $this->namedRoutes[$route->getName()] = $route->getUri();
                }

                // Resolve route middleware aliases, preserving `alias:param,...` syntax.
                $routeMiddleware = array_map(function ($entry) {
                    [$alias, $paramString] = array_pad(explode(':', $entry, 2), 2, null);
                    $class = $this->kernel?->getRouteMiddleware($alias) ?? $alias;
                    return $paramString !== null ? $class . ':' . $paramString : $class;
                }, $route->getMiddleware());

                $core = function (Request $request) use ($route, $params) {
                    return $this->executeAction($route->getAction(), $request, $params);
                };

                if ($this->kernel) {
                    return $this->kernel->handle($request, $core, $routeMiddleware);
                }

                return $core($request);
            }
        }

        return Response::notFound();
    }

    protected function executeAction(mixed $action, Request $request, array $params): Response
    {
        try {
            $args = array_values($params);

            if ($action instanceof \Closure) {
                $result = call_user_func_array($action, $args);
            } elseif (is_array($action) && count($action) === 2) {
                [$controller, $method] = $action;
                $instance = new $controller();

                if (!method_exists($instance, $method) && method_exists($instance, '__invoke')) {
                    $result = call_user_func_array($instance, $args);
                } else {
                    $result = call_user_func_array(
                        [$instance, $method],
                        $this->resolveControllerArguments($instance, $method, $request, $params)
                    );
                }
            } else {
                return Response::abort(500);
            }

            if ($result instanceof Response) {
                return $result;
            }

            return Response::make((string) $result);
        } catch (\Throwable $e) {
            $handler = new \Mova\Exceptions\Handler();

            return $handler->render($request, $e);
        }
    }

    /**
     * Build the argument list for a controller method, injecting the current
     * Request into Request-typed parameters and filling the rest from route params.
     */
    protected function resolveControllerArguments(object $instance, string $method, Request $request, array $routeParams): array
    {
        $reflection = new \ReflectionMethod($instance, $method);
        $routeArgs = array_values($routeParams);
        $args = [];

        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type && !$type->isBuiltin()) {
                $className = $type->getName();

                if (is_a($request, $className)) {
                    $args[] = $request;
                    continue;
                }
            }

            if (!empty($routeArgs)) {
                $args[] = array_shift($routeArgs);
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $args[] = $parameter->getDefaultValue();
            }
        }

        return $args;
    }

    public function route(string $name, array $params = []): string
    {
        // Ensure namedRoutes are populated (may not have gone through dispatch yet)
        foreach ($this->routes as $route) {
            if ($route->getName() && !isset($this->namedRoutes[$route->getName()])) {
                $this->namedRoutes[$route->getName()] = $route->getUri();
            }
        }

        if (!isset($this->namedRoutes[$name])) {
            throw new \RuntimeException("Route [{$name}] not defined.");
        }

        $uri = $this->namedRoutes[$name];

        foreach ($params as $key => $value) {
            $uri = str_replace("{{$key}}", $value, $uri);
        }

        return $uri;
    }

    public function hasRoute(string $name): bool
    {
        // Ensure namedRoutes are populated before checking
        foreach ($this->routes as $route) {
            if ($route->getName() && !isset($this->namedRoutes[$route->getName()])) {
                $this->namedRoutes[$route->getName()] = $route->getUri();
            }
        }

        return isset($this->namedRoutes[$name]);
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }
}

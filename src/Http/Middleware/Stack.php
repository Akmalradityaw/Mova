<?php

namespace Mova\Http\Middleware;

use Mova\Container\Container;
use Mova\Http\Request;
use Mova\Http\Response;

class Stack
{
    protected Container $container;
    protected array $middleware = [];

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    public function add(string|array $middleware): void
    {
        if (is_array($middleware)) {
            $this->middleware = array_merge($this->middleware, $middleware);
        } else {
            $this->middleware[] = $middleware;
        }
    }

    public function run(Request $request, callable $core): Response
    {
        $pipeline = array_reduce(
            array_reverse($this->middleware),
            function (callable $next, string $middlewareClass) {
                return function (Request $request) use ($next, $middlewareClass) {
                    /** @var Middleware $middleware */
                    $middleware = $this->container->make($middlewareClass);
                    return $middleware->handle($request, $next);
                };
            },
            $core
        );

        return $pipeline($request);
    }
}

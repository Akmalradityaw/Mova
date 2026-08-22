<?php

namespace Mova\Container;

use Closure;
use ReflectionClass;

class Container
{
    protected array $bindings = [];
    protected array $instances = [];

    public function bind(string $abstract, string|Closure $concrete): void
    {
        $this->bindings[$abstract] = $concrete;
    }

    public function instance(string $abstract, mixed $instance): void
    {
        $this->instances[$abstract] = $instance;
    }

    public function make(string $abstract): mixed
    {
        // Return existing instance
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        // Resolve from binding
        if (isset($this->bindings[$abstract])) {
            $concrete = $this->bindings[$abstract];

            if ($concrete instanceof Closure) {
                return $concrete($this);
            }

            return $this->make($concrete);
        }

        // Auto-resolve
        return $this->resolve($abstract);
    }

    protected function resolve(string $abstract): mixed
    {
        $reflection = new ReflectionClass($abstract);

        if (!$reflection->isInstantiable()) {
            throw new \Exception("Cannot resolve [{$abstract}]");
        }

        $constructor = $reflection->getConstructor();

        if (!$constructor) {
            $instance = new $abstract;
            $this->instances[$abstract] = $instance;
            return $instance;
        }

        $dependencies = [];
        foreach ($constructor->getParameters() as $param) {
            $type = $param->getType();
            if ($type && !$type->isBuiltin()) {
                $dependencies[] = $this->make($type->getName());
            }
        }

        $instance = $reflection->newInstanceArgs($dependencies);
        $this->instances[$abstract] = $instance;

        return $instance;
    }
}
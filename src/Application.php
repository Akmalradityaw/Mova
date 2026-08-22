<?php

namespace Mova;

use Mova\Container\Container;

class Application
{
    /**
     * MOVA Framework version.
     * Single source of truth — edit here to bump the version.
     */
    public const VERSION = '0.9.0';

    protected static ?Application $instance = null;
    protected Container $container;
    protected array $config = [];
    protected array $providers = [];

    public function __construct(Container $container)
    {
        $this->container = $container;
        $this->container->instance('app', $this);
        $this->container->instance(static::class, $this);
        static::$instance = $this;
    }

    /**
     * Get singleton instance.
     */
    public static function getInstance(): ?Application
    {
        return static::$instance;
    }

    public function getContainer(): Container
    {
        return $this->container;
    }

    public function make(string $abstract): mixed
    {
        return $this->container->make($abstract);
    }

    public function loadEnvironment(string $path): void
    {
        if (!file_exists($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                $_ENV[$key] = $value;
                putenv("{$key}={$value}");
            }
        }
    }

    public function loadConfig(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        foreach (glob($path . '/*.php') as $file) {
            $name = basename($file, '.php');
            $this->config[$name] = require $file;
        }
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function config(string $key, mixed $default = null): mixed
    {
        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public function registerProvider(string $provider): void
    {
        if (in_array($provider, $this->providers, true)) {
            return;
        }

        $instance = new $provider($this);
        $instance->register();
        $this->providers[] = $provider;
    }

    public function basePath(string $path = ''): string
    {
        static $root = null;

        if ($root === null) {
            if (defined('MOVA_BASE_PATH')) {
                $root = MOVA_BASE_PATH;
            } else {
                $reflection = new \ReflectionClass($this);
                $root = dirname(dirname($reflection->getFileName()));
            }
        }

        return $this->joinPath($root, $path);
    }

    public function appPath(string $path = ''): string
    {
        return $this->joinPath($this->basePath('app'), $path);
    }

    public function resourcePath(string $path = ''): string
    {
        return $this->joinPath($this->basePath('resources'), $path);
    }

    public function storagePath(string $path = ''): string
    {
        return $this->joinPath($this->basePath('storage'), $path);
    }

    private function joinPath(string $base, string $path): string
    {
        if ($path === '') {
            return $base;
        }

        return $base . DIRECTORY_SEPARATOR . ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $path), '/\\');
    }
}
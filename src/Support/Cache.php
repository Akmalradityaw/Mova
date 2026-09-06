<?php

namespace Mova\Support;

use Closure;

class Cache
{
    protected string $path;
    protected string $driver;
    protected int $defaultTtl;
    protected string $prefix;
    protected array $memory = [];

    public function __construct(string $path, string $driver = 'file', int $defaultTtl = 300, string $prefix = '')
    {
        $this->path = rtrim($path, '/\\');
        $this->driver = $driver;
        $this->defaultTtl = $defaultTtl;
        $this->prefix = $prefix;

        if ($driver === 'file' && !is_dir($this->path)) {
            @mkdir($this->path, 0755, true);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $record = $this->read($key);

        if ($record === null || ($record['expires'] ?? 0) < time()) {
            if ($record !== null) {
                $this->deleteFile($key);
            }

            return $default instanceof Closure ? $default() : $default;
        }

        return $record['value'];
    }

    public function has(string $key): bool
    {
        $record = $this->read($key);

        return $record !== null && ($record['expires'] ?? 0) >= time();
    }

    public function put(string $key, mixed $value, ?int $ttl = null): bool
    {
        $record = ['value' => $value, 'expires' => time() + ($ttl ?? $this->defaultTtl)];

        if ($this->driver === 'array') {
            $this->memory[$this->prefix . $key] = $record;

            return true;
        }

        return file_put_contents($this->file($key), serialize($record), LOCK_EX) !== false;
    }

    public function forever(string $key, mixed $value): bool
    {
        return $this->put($key, $value, 315360000);
    }

    public function remember(string $key, ?int $ttl, Closure $callback): mixed
    {
        if ($this->has($key)) {
            return $this->get($key);
        }

        $value = $callback();
        $this->put($key, $value, $ttl);

        return $value;
    }

    public function forget(string $key): bool
    {
        if ($this->driver === 'array') {
            unset($this->memory[$this->prefix . $key]);

            return true;
        }

        $file = $this->file($key);

        if (file_exists($file)) {
            return @unlink($file);
        }

        return false;
    }

    public function flush(): bool
    {
        if ($this->driver === 'array') {
            $this->memory = [];

            return true;
        }

        foreach (glob($this->path . DIRECTORY_SEPARATOR . '*.cache') ?: [] as $file) {
            @unlink($file);
        }

        return true;
    }

    public function getDriver(): string
    {
        return $this->driver;
    }

    public function getDefaultTtl(): int
    {
        return $this->defaultTtl;
    }

    protected function read(string $key): ?array
    {
        if ($this->driver === 'array') {
            return $this->memory[$this->prefix . $key] ?? null;
        }

        $file = $this->file($key);

        if (!file_exists($file)) {
            return null;
        }

        $record = @unserialize((string) @file_get_contents($file));

        return is_array($record) ? $record : null;
    }

    protected function deleteFile(string $key): void
    {
        if ($this->driver === 'file') {
            @unlink($this->file($key));
        }
    }

    protected function file(string $key): string
    {
        return $this->path . DIRECTORY_SEPARATOR . sha1($this->prefix . $key) . '.cache';
    }
}

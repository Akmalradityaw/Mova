<?php

namespace Mova\Console;

class Input
{
    protected array $arguments;
    protected array $options;

    public function __construct(array $arguments = [], array $options = [])
    {
        $this->arguments = $arguments;
        $this->options = $options;
    }

    /**
     * Get argument by index (0-based).
     */
    public function argument(int $index = 0, mixed $default = null): mixed
    {
        return $this->arguments[$index] ?? $default;
    }

    /**
     * Get all arguments.
     */
    public function arguments(): array
    {
        return $this->arguments;
    }

    /**
     * Get option value.
     */
    public function option(string $name, mixed $default = null): mixed
    {
        return $this->options[$name] ?? $default;
    }

    /**
     * Check whether option exists.
     */
    public function hasOption(string $name): bool
    {
        return array_key_exists($name, $this->options);
    }

    /**
     * Get all options.
     */
    public function options(): array
    {
        return $this->options;
    }
}
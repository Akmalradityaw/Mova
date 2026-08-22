<?php

namespace Mova\Events;

class Event
{
    protected array $payload = [];

    public function __construct(array $payload = [])
    {
        $this->payload = $payload;
    }

    /**
     * Get event payload.
     */
    public function payload(): array
    {
        return $this->payload;
    }

    /**
     * Get event name (default: class name).
     */
    public function getName(): string
    {
        return static::class;
    }
}
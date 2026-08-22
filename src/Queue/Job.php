<?php

namespace Mova\Queue;

class Job
{
    protected array $payload = [];

    public function __construct(array $payload = [])
    {
        $this->payload = $payload;
    }

    /**
     * Handle job.
     */
    public function handle(): void
    {
        // Override in subclass
    }

    /**
     * Get job payload.
     */
    public function payload(): array
    {
        return $this->payload;
    }
}
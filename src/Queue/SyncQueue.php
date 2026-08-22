<?php

namespace Mova\Queue;

class SyncQueue
{
    /**
     * Push job to queue (execute immediately).
     */
    public function push(Job $job): mixed
    {
        return $job->handle();
    }

    /**
     * Push job with delay (ignored in sync).
     */
    public function later(int $delaySeconds, Job $job): mixed
    {
        // Sync queue does not support delay — execute immediately
        return $job->handle();
    }
}
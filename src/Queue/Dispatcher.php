<?php

namespace Mova\Queue;

class Dispatcher
{
    protected SyncQueue $queue;

    public function __construct(SyncQueue $queue)
    {
        $this->queue = $queue;
    }

    /**
     * Dispatch job to queue.
     */
    public function dispatch(Job $job): mixed
    {
        return $this->queue->push($job);
    }

    /**
     * Dispatch job with delay.
     */
    public function dispatchLater(int $delaySeconds, Job $job): mixed
    {
        return $this->queue->later($delaySeconds, $job);
    }
}
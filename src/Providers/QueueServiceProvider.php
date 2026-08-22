<?php

namespace Mova\Providers;

use Mova\Application;
use Mova\Queue\Dispatcher as QueueDispatcher;
use Mova\Queue\SyncQueue;

class QueueServiceProvider
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function register(): void
    {
        $syncQueue = new SyncQueue();
        $dispatcher = new QueueDispatcher($syncQueue);

        $this->app->getContainer()->instance('queue', $dispatcher);
    }
}
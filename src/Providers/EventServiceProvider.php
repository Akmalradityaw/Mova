<?php

namespace Mova\Providers;

use Mova\Application;
use Mova\Events\Dispatcher;

class EventServiceProvider
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function register(): void
    {
        $this->app->getContainer()->instance('events', new Dispatcher());
    }
}
<?php

namespace Mova\Providers;

use Mova\Application;
use Mova\Http\Session\Session;

class SessionServiceProvider
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function register(): void
    {
        $sessionPath = $this->app->storagePath('framework/sessions');

        $this->app->getContainer()->instance('session', new Session($sessionPath));
    }
}

<?php

namespace Mova\Providers;

use Mova\Application;
use Mova\Auth\AuthManager;
use Mova\Auth\SessionGuard;

class AuthServiceProvider
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function register(): void
    {
        $session = $this->app->getContainer()->make('session');
        $guard = new SessionGuard($session);
        $manager = new AuthManager($this->app, $guard);

        $model = $this->app->config('auth.providers.users.model', \App\Entities\User::class);

        $this->app->getContainer()->bind('auth.provider', function () use ($model) {
            return new $model();
        });

        $this->app->getContainer()->instance('auth', $manager);
    }
}
<?php

namespace Mova\Providers;

use Mova\Application;
use Mova\Database\TenantManager;

class TenantServiceProvider
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function register(): void
    {
        $this->app->getContainer()->instance('tenant', new TenantManager($this->app));
    }
}

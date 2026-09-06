<?php

namespace Mova\Providers;

use Mova\Application;
use Mova\Support\Cache;

class CacheServiceProvider
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function register(): void
    {
        $driver = $this->app->config('cache.driver', 'file');
        $ttl = (int) $this->app->config('cache.default_ttl', 300);
        $prefix = (string) $this->app->config('cache.prefix', '');

        $this->app->getContainer()->instance(
            'cache',
            new Cache($this->app->storagePath('cache'), $driver, $ttl, $prefix)
        );
    }
}

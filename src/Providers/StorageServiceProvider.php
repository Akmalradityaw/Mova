<?php

namespace Mova\Providers;

use Mova\Application;
use Mova\Storage\Filesystem;

class StorageServiceProvider
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function register(): void
    {
        $storagePath = $this->app->storagePath('app');

        if (!is_dir($storagePath)) {
            mkdir($storagePath, 0755, true);
        }

        $this->app->getContainer()->instance('storage', new Filesystem($storagePath));
    }
}
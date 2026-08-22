<?php

namespace Mova\Providers;

use Mova\Application;
use Mova\Database\Connection;
use Mova\Database\Schema;

class DatabaseServiceProvider
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function register(): void
    {
        $this->app->getContainer()->bind('db', function () {
            $connectionName = $this->app->config('database.default');
            $config = $this->app->config('database.connections.' . $connectionName);

            if (!is_array($config)) {
                throw new \RuntimeException("Database connection [{$connectionName}] is not configured.");
            }

            $connection = new Connection($config);
            Schema::setConnection($connection);
            return $connection;
        });
    }
}
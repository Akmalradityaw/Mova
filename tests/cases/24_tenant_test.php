<?php

/**
 * Case: Multi-tenant — TenantManager resolution, switching & isolation.
 *
 * Covers disabled default, header/subdomain/fixed resolvers, strict
 * switchTo(), per-tenant sqlite isolation, key prefixes, helpers,
 * the ResolveTenant middleware, and migrate --tenant end-to-end.
 */

use Mova\Application;
use Mova\Console\Commands\MigrateCommand;
use Mova\Console\Input;
use Mova\Database\Connection;
use Mova\Database\TenantManager;
use Mova\Database\TenantNotFoundException;
use Mova\Http\Response;
use Mova\Tests\Runner;
use App\Http\Middleware\ResolveTenantMiddleware;

$app = app_boot(false);

function tenant_default(Application $app): string
{
    return (string) $app->config('database.tenant.default', 'public');
}

return [
    'disabled by default resolves default tenant' => function () use ($app) {
        $manager = new TenantManager($app, ['enabled' => false]);
        Runner::assertFalse($manager->enabled());
        Runner::assertSame(tenant_default($app), $manager->resolve());
        Runner::assertSame(tenant_default($app), $manager->current());
    },

    'header resolver reads X-Tenant-ID' => function () use ($app) {
        $manager = new TenantManager($app, ['enabled' => true, 'resolver' => 'header']);
        $request = make_request('GET', '/', [], [], ['HTTP_X_TENANT_ID' => 'acme']);
        Runner::assertSame('acme', $manager->resolve($request));
        Runner::assertSame('acme', $manager->current());
    },

    'header resolver falls back to default when missing' => function () use ($app) {
        $manager = new TenantManager($app, ['enabled' => true, 'resolver' => 'header']);
        reset_superglobals();
        Runner::assertSame(tenant_default($app), $manager->resolve(make_request('GET', '/')));
    },

    'subdomain resolver extracts first label' => function () use ($app) {
        $manager = new TenantManager($app, ['enabled' => true, 'resolver' => 'subdomain']);
        Runner::assertSame(
            'acme',
            $manager->resolve(make_request('GET', '/', [], [], ['HTTP_HOST' => 'acme.example.com']))
        );
        Runner::assertSame(
            'acme',
            $manager->resolve(make_request('GET', '/', [], [], ['HTTP_HOST' => 'www.acme.example.com']))
        );
    },

    'subdomain resolver falls back on bare host or bad chars' => function () use ($app) {
        $manager = new TenantManager($app, ['enabled' => true, 'resolver' => 'subdomain']);
        Runner::assertSame(tenant_default($app), $manager->resolve(make_request('GET', '/')));
        Runner::assertSame(
            tenant_default($app),
            $manager->resolve(make_request('GET', '/', [], [], ['HTTP_HOST' => 'bad!.example.com']))
        );
    },

    'fixed resolver always returns default' => function () use ($app) {
        $manager = new TenantManager($app, ['enabled' => true, 'resolver' => 'fixed']);
        $request = make_request('GET', '/', [], [], ['HTTP_X_TENANT_ID' => 'acme']);
        Runner::assertSame(tenant_default($app), $manager->resolve($request));
    },

    'switchTo rejects empty and invalid identifiers' => function () use ($app) {
        $manager = new TenantManager($app);
        foreach (['', '   ', 'has space', 'bad/id', null] as $bad) {
            Runner::assertThrows(TenantNotFoundException::class, function () use ($manager, $bad) {
                $manager->switchTo($bad);
            });
        }
        Runner::assertSame('ok-1_A', $manager->switchTo('ok-1_A'));
    },

    'sqlite connections are isolated per tenant' => function () use ($app) {
        $dir = storage_path('test-tmp/tenant');
        recursive_rmdir($dir);

        $manager = new TenantManager($app, ['enabled' => true, 'connection' => ['driver' => 'sqlite']]);
        $manager->setDatabasePattern($dir . '/tenant_{tenant}.sqlite');

        $acme = $manager->connection('acme');
        $acme->execute('CREATE TABLE notes (id INTEGER PRIMARY KEY AUTOINCREMENT, body VARCHAR(255))');
        $acme->execute('INSERT INTO notes (body) VALUES (?)', ['hello-acme']);

        $globex = $manager->connection('globex');
        $globex->execute('CREATE TABLE notes (id INTEGER PRIMARY KEY AUTOINCREMENT, body VARCHAR(255))');

        Runner::assertNotSame($acme, $globex);
        Runner::assertCount(1, $acme->fetchAll('SELECT * FROM notes'));
        Runner::assertCount(0, $globex->fetchAll('SELECT * FROM notes'));

        $manager->purge('acme');
        Runner::assertNotSame($acme, $manager->connection('acme'));
    },

    'prefix() namespaces keys per tenant' => function () use ($app) {
        $manager = new TenantManager($app);
        $manager->switchTo('acme');
        Runner::assertSame('tenant_acme_', $manager->prefix());
        Runner::assertSame('tenant_globex_', $manager->prefix('globex'));
    },

    'tenant() helpers resolve manager and prefix' => function () use ($app) {
        Runner::assertInstanceOf(TenantManager::class, app('tenant'));
        Runner::assertInstanceOf(TenantManager::class, tenant());
        Runner::assertSame(
            'tenant_' . tenant_default($app) . '_',
            tenant_prefix()
        );
    },

    'ResolveTenantMiddleware resolves from request' => function () use ($app) {
        $app->getContainer()->instance(
            'tenant',
            new TenantManager($app, ['enabled' => true, 'resolver' => 'header'])
        );

        $request = make_request('GET', '/', [], [], ['HTTP_X_TENANT_ID' => 'web1']);
        $resp = (new ResolveTenantMiddleware())->handle($request, fn () => Response::make('OK'));

        Runner::assertSame(200, $resp->getStatusCode());
        Runner::assertSame('web1', app('tenant')->current());
    },

    'migrate --tenant runs real migrations into tenant DB' => function () use ($app) {
        $dir = storage_path('test-tmp/tenant-cli');
        recursive_rmdir($dir);

        /** @var TenantManager $manager */
        $manager = new TenantManager($app, ['enabled' => true, 'connection' => ['driver' => 'sqlite']]);
        $app->getContainer()->instance('tenant', $manager);
        $manager->setDatabasePattern($dir . '/tenant_{tenant}.sqlite');

        $cmd = new MigrateCommand($app);
        $exit = $cmd->execute(new Input(['migrate'], ['tenant' => 'cli1']));
        Runner::assertSame(0, $exit);

        $db = new Connection(['driver' => 'sqlite', 'database' => $dir . '/tenant_cli1.sqlite']);
        $tables = array_column(
            $db->fetchAll("SELECT name FROM sqlite_master WHERE type='table'"),
            'name'
        );
        foreach (['users', 'products', 'password_reset_tokens', 'migrations'] as $expected) {
            Runner::assertTrue(in_array($expected, $tables, true), "tenant DB has {$expected}");
        }

        $manager->purge();
    },
];

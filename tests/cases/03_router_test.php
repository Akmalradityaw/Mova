<?php

/**
 * Case: Routing — Route & Router unit
 *
 * Tests Route::matches, static helpers, group+middleware merge,
 * named routes, resource.
 */

use Mova\Routing\Route;
use Mova\Routing\Router;
use Mova\Tests\Runner;

$app = app_boot(false);

return [
    'Route::matches matches URI + resets params' => function () {
        $route = new Route('GET', '/users/{id}', fn () => null);
        $params = $route->matches('GET', '/users/42');
        Runner::assertNotSame(false, $params);
        Runner::assertSame('42', $params['id']);
    },

    'Route::matches rejects different method' => function () {
        $route = new Route('GET', '/users/{id}', fn () => null);
        Runner::assertSame(false, $route->matches('POST', '/users/42'));
    },

    'Route::matches rejects non-matching URI' => function () {
        $route = new Route('GET', '/users/{id}', fn () => null);
        Runner::assertSame(false, $route->matches('GET', '/products/42'));
        Runner::assertSame(false, $route->matches('GET', '/users'));
    },

    'Route::matches multiple params' => function () {
        $route = new Route('GET', '/blog/{year}/{slug}', fn () => null);
        $params = $route->matches('GET', '/blog/2026/hello-world');
        Runner::assertNotSame(false, $params);
        Runner::assertSame('2026', $params['year']);
        Runner::assertSame('hello-world', $params['slug']);
    },

    'Route static get/post/put/delete registered' => function () {
        Route::get('/static-get', fn () => 'g');
        Route::post('/static-post', fn () => 'p');
        Route::put('/static-put', fn () => 'u');
        Route::delete('/static-del', fn () => 'd');

        $routes = Router::getInstance()->getRoutes();
        $methods = array_map(fn ($r) => $r->getMethod(), $routes);
        Runner::assertContains('GET', $methods);
        Runner::assertContains('POST', $methods);
        Runner::assertContains('PUT', $methods);
        Runner::assertContains('DELETE', $methods);
    },

    'Route::any registers all methods' => function () {
        router_reset();
        Route::any('/dump', fn () => 'dump');
        $methods = array_map(fn ($r) => $r->getMethod(), Router::getInstance()->getRoutes());
        foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'] as $m) {
            Runner::assertContains($m, $methods, "any() must register {$m}");
        }
    },

    'Route::name() sets the name' => function () {
        router_reset();
        $route = Route::get('/named', fn () => null)->name('named.route');
        Runner::assertSame('named.route', $route->getName());
    },

    'Router::route() resolves named route' => function () {
        router_reset();
        Route::get('/users/{id}/edit', fn () => null)->name('users.edit');

        // namedRoutes is filled on first dispatch
        $resp = Router::getInstance()->dispatch(make_request('GET', '/users/7/edit'));
        Runner::assertSame(200, $resp->getStatusCode());

        Runner::assertSame('/users/7/edit', Router::getInstance()->route('users.edit', ['id' => 7]));
    },

    'Router::route() throws if name not found' => function () {
        router_reset();
        Runner::assertThrows(\RuntimeException::class, function () {
            Router::getInstance()->route('none.existent');
        });
    },

    'Router::group() applies middleware to route' => function () {
        router_reset();
        Router::getInstance()->group(['middleware' => ['auth']], function () {
            Route::get('/grouped', fn () => null);
        });

        $routes = Router::getInstance()->getRoutes();
        $found = null;
        foreach ($routes as $r) {
            if ($r->getUri() === '/grouped') $found = $r;
        }
        Runner::assertNotNull($found, 'route /grouped must exist');
        Runner::assertSame(['auth'], $found->getMiddleware());
    },

    'Route::resource registers 7 CRUD routes' => function () {
        router_reset();
        Route::resource('/products', 'ProductController');
        $routes = Router::getInstance()->getRoutes();
        Runner::assertCount(7, $routes);

        $names = array_map(fn ($r) => $r->getName(), $routes);
        foreach (['products.index', 'products.create', 'products.store', 'products.show', 'products.edit', 'products.update', 'products.destroy'] as $n) {
            Runner::assertContains($n, $names, "resource must have route {$n}");
        }
    },

    'Router::addRoute without group has no middleware' => function () {
        router_reset();
        Route::get('/plain', fn () => null);
        $routes = Router::getInstance()->getRoutes();
        Runner::assertSame([], $routes[0]->getMiddleware());
    },
];

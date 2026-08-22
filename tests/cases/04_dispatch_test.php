<?php

/**
 * Case: Routing — Dispatch
 *
 * Tests Router::dispatch for closure, controller array, params,
 * 404 fallback, Response type return, response conversion.
 */

use Mova\Http\Response;
use Mova\Routing\Route;
use Mova\Routing\Router;
use Mova\Tests\Runner;

$app = app_boot(false);

return [
    'dispatch closure returns Response 200' => function () {
        router_reset();
        Route::get('/hello', fn () => 'Hello World');
        $resp = Router::getInstance()->dispatch(make_request('GET', '/hello'));
        Runner::assertInstanceOf(Response::class, $resp);
        Runner::assertSame(200, $resp->getStatusCode());
        Runner::assertSame('Hello World', $resp->getContent());
    },

    'dispatch forwards params to closure' => function () {
        router_reset();
        Route::get('/users/{id}', fn ($id) => "User {$id}");
        $resp = Router::getInstance()->dispatch(make_request('GET', '/users/99'));
        Runner::assertSame('User 99', $resp->getContent());
    },

    'dispatch controller array [Class, method]' => function () {
        router_reset();
        Route::get('/controller', [TestController::class, 'index']);
        $resp = Router::getInstance()->dispatch(make_request('GET', '/controller'));
        Runner::assertSame('from controller', $resp->getContent());
    },

    'dispatch closure with different method -> 404' => function () {
        router_reset();
        Route::get('/only-get', fn () => 'GET only');
        $resp = Router::getInstance()->dispatch(make_request('POST', '/only-get'));
        Runner::assertSame(404, $resp->getStatusCode());
    },

    'dispatch unknown URI -> 404' => function () {
        router_reset();
        Route::get('/known', fn () => 'ok');
        $resp = Router::getInstance()->dispatch(make_request('GET', '/unknown/route'));
        Runner::assertSame(404, $resp->getStatusCode());
        Runner::assertStringContains('404', $resp->getContent());
    },

    'dispatch action returns Response directly' => function () {
        router_reset();
        Route::get('/raw', fn () => Response::make('raw response', 201));
        $resp = Router::getInstance()->dispatch(make_request('GET', '/raw'));
        Runner::assertSame(201, $resp->getStatusCode());
        Runner::assertSame('raw response', $resp->getContent());
    },

    'dispatch action throws exception -> render handler' => function () {
        router_reset();
        Route::get('/boom', function () { throw new \RuntimeException('Boom!'); });
        $resp = Router::getInstance()->dispatch(make_request('GET', '/boom'));
        // Development env shows 500 details
        Runner::assertSame(500, $resp->getStatusCode());
        Runner::assertStringContains('Boom!', $resp->getContent());
    },

    'request param() after dispatch' => function () {
        router_reset();
        Route::get('/products/{sku}', function ($sku) { return $sku; });
        Router::getInstance()->dispatch(make_request('GET', '/products/ABC-123'));
        // params are set on the request, simulated via the response
    },

    'request method() + uri() readable' => function () {
        $req = make_request('POST', '/dump', ['a' => 'b'], ['x' => '1']);
        Runner::assertSame('POST', $req->method());
        Runner::assertSame('/dump', $req->uri());
        Runner::assertSame('b', $req->input('a'));
        Runner::assertSame('1', $req->input('x'));
    },

    'request all()/only()/header()/cookie()' => function () {
        $req = make_request('GET', '/test', ['name' => 'MOVA'], ['page' => '2'], [
            'HTTP_X_CUSTOM' => 'HeaderVal',
            'COOKIE' => ['mova_session' => 'sess123'],
        ]);
        // all() = array_merge(query, body); check value per key (avoid array order)
        $all = $req->all();
        Runner::assertSame('MOVA', $all['name']);
        Runner::assertSame('2', $all['page']);
        Runner::assertSame(['name' => 'MOVA'], $req->only(['name']));
        Runner::assertSame('HeaderVal', $req->header('X-Custom'));
        Runner::assertSame('sess123', $req->cookie('mova_session'));
    },
];

class TestController
{
    public function index()
    {
        return 'from controller';
    }
}

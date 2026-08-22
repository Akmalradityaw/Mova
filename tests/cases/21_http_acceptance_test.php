<?php

/**
 * Case: HTTP Acceptance (in-process dispatch + CSRF)
 *
 * Tests router + kernel end-to-end via Router::dispatch with the real
 * routes/web.php: GET / (home), POST / (POST OK), /token (csrf),
 * /dump, unknown route → 404.
 */

use Mova\Http\Response;
use Mova\Routing\Router;
use Mova\Tests\Runner;

$app = app_boot(true); // load routes/web.php

// ─── Direct dispatch helper ──────────────

function http_dispatch(string $method, string $uri, array $post = [], array $query = [], array $server = []): Response
{
    reset_superglobals();
    $request = make_request($method, $uri, $post, $query, $server);
    return Router::getInstance()->dispatch($request);
}

function http_csrf_token(): string
{
    reset_superglobals();
    $resp = Router::getInstance()->dispatch(make_request('GET', '/token'));
    return $resp->getContent();
}

function http_with_session(string $method, string $uri, array $post = [], array $query = []): Response
{
    $token = http_csrf_token();
    $sid = app('session')->getId();
    return http_dispatch($method, $uri, $post, $query, ['COOKIE' => ['mova_session' => $sid]]);
}

return [
    'GET / -> 200 contains welcome content' => function () {
        $resp = http_dispatch('GET', '/');
        Runner::assertInstanceOf(Response::class, $resp);
        Runner::assertSame(200, $resp->getStatusCode());
        Runner::assertStringContains('MOVA', $resp->getContent());
        Runner::assertStringContains('Clean architecture', $resp->getContent());
    },

    'POST / -> 200 "POST OK"' => function () {
        $resp = http_with_session('POST', '/', ['_token' => http_csrf_token()]);
        Runner::assertSame(200, $resp->getStatusCode());
        Runner::assertSame('POST OK', $resp->getContent());
    },

    'GET /token -> csrf token string' => function () {
        $resp = http_dispatch('GET', '/token');
        Runner::assertSame(200, $resp->getStatusCode());
        Runner::assertTrue(strlen($resp->getContent()) === 64, 'csrf token must be 64 hex chars');
    },

    'GET /dump -> json response' => function () {
        $resp = http_dispatch('GET', '/dump', [], ['page' => '2']);
        $data = json_decode($resp->getContent(), true);
        Runner::assertNotNull($data, 'dump must be valid json');
        Runner::assertSame('GET', $data['method']);
        Runner::assertSame('2', $data['get']['page']);
    },

    'POST /dump -> method POST inside json' => function () {
        $resp = http_with_session('POST', '/dump', ['name' => 'mova', '_token' => http_csrf_token()]);
        $data = json_decode($resp->getContent(), true);
        Runner::assertSame('POST', $data['method']);
        Runner::assertSame('mova', $data['post']['name']);
    },

    'GET /not-found -> 404' => function () {
        $resp = http_dispatch('GET', '/tidak-ada-route');
        Runner::assertSame(404, $resp->getStatusCode());
        Runner::assertStringContains('404', $resp->getContent());
    },

    'route helper route("home") = "/"' => function () {
        Router::getInstance()->dispatch(make_request('GET', '/'));
        Runner::assertSame('/', route('home'));
    },

    'kernel route middleware alias available' => function () {
        $kernel = new \Mova\Http\Kernel(app()->getContainer());
        Runner::assertSame(\App\Http\Middleware\WebMiddleware::class, $kernel->getRouteMiddleware('web'));
        Runner::assertSame(\App\Http\Middleware\AuthMiddleware::class, $kernel->getRouteMiddleware('auth'));
        Runner::assertNull($kernel->getRouteMiddleware('tidak-ada'));
    },

    'kernel middleware stack global = StartSession + VerifyCsrfToken' => function () {
        $kernel = new \Mova\Http\Kernel(app()->getContainer());
        $mw = $kernel->middleware();
        Runner::assertContains(\Mova\Http\Middleware\StartSession::class, $mw);
        Runner::assertContains(\Mova\Http\Middleware\VerifyCsrfToken::class, $mw);
    },

    'request validate() throws ValidationException on failure' => function () {
        reset_superglobals();
        $req = new \Mova\Http\Request();
        Runner::assertThrows(\Mova\Validation\ValidationException::class, function () use ($req) {
            $req->validate(['name' => 'required']);
        });
    },

    'request validate() passes and returns valid data' => function () {
        reset_superglobals();
        $_POST['email'] = 'test@example.com';
        $req = new \Mova\Http\Request();
        $validated = $req->validate(['email' => 'email|required']);
        Runner::assertSame('test@example.com', $validated['email']);
    },
];

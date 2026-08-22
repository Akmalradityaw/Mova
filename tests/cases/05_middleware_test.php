<?php

/**
 * Case: Middleware Stack
 *
 * Tests Stack LIFO pipeline, StartSession (cookie + save),
 * VerifyCsrfToken (GET exempt + 419 mismatch).
 */

use Mova\Container\Container;
use Mova\Http\Middleware\Middleware;
use Mova\Http\Middleware\Stack;
use Mova\Http\Request;
use Mova\Http\Response;
use Mova\Http\Session\Session;
use Mova\Tests\Runner;

$app = app_boot(false);

// ─── Test middleware for ordering ──────────

class MwA implements Middleware
{
    public function handle(Request $request, callable $next): Response
    {
        $ctx = $request->mqContext ?? ['order' => [], 'after' => []];
        $ctx['order'][] = 'A';
        $request->mqContext = $ctx;
        $resp = $next($request);
        $ctx = $request->mqAfter ?? [];
        $ctx[] = 'A';
        $request->mqAfter = $ctx;
        return $resp;
    }
}

class MwB implements Middleware
{
    public function handle(Request $request, callable $next): Response
    {
        $ctx = $request->mqContext ?? ['order' => [], 'after' => []];
        $ctx['order'][] = 'B';
        $request->mqContext = $ctx;
        $resp = $next($request);
        $ctx = $request->mqAfter ?? [];
        $ctx[] = 'B';
        $request->mqAfter = $ctx;
        return $resp;
    }
}

return [
    'Stack run processes all middleware' => function () use ($app) {
        $stack = new Stack($app->getContainer());
        $stack->add([MwA::class, MwB::class]);

        reset_superglobals();
        $request = new Request();
        $request->mqContext = ['order' => [], 'after' => []];

        $resp = $stack->run($request, function (Request $req) {
            $ctx = $req->mqContext;
            $ctx['order'][] = 'core';
            $req->mqContext = $ctx;
            return Response::make('done');
        });

        Runner::assertStringContains('done', $resp->getContent());
    },

    'Stack execution order before: B -> A -> core (LIFO)' => function () use ($app) {
        $stack = new Stack($app->getContainer());
        $stack->add([MwA::class, MwB::class]);

        reset_superglobals();
        $request = new Request();
        $request->mqContext = ['order' => [], 'after' => []];
        $request->mqAfter = [];

        $resp = $stack->run($request, function (Request $req) {
            $ctx = $req->mqContext;
            $ctx['order'][] = 'core';
            $req->mqContext = $ctx;
            return Response::make('done');
        });

        $order = $request->mqContext['order'] ?? [];
        // array_reduce(array_reverse([MwA,MwB])) → MwA wraps MwB wraps core
        // before: A, B, core; after (unwrap): B, A
        Runner::assertSame('A', $order[0] ?? null, 'first before order');
        Runner::assertSame('B', $order[1] ?? null, 'second before order');
        Runner::assertSame('core', $order[2] ?? null, 'core last');

        // after (unwrap): B, A
        $after = $request->mqAfter ?? [];
        Runner::assertSame('B', $after[0] ?? null, 'first after');
        Runner::assertSame('A', $after[1] ?? null, 'second after');
    },

    'StartSession sets ID from cookie + starts session' => function () use ($app) {
        $sessionPath = storage_path('framework/sessions');
        $session = new Session($sessionPath);
        $app->getContainer()->instance('session', $session);

        reset_superglobals();
        $_COOKIE['mova_session'] = 'abc123';
        $request = new Request();

        $mw = new \Mova\Http\Middleware\StartSession();
        $mw->handle($request, function (Request $req) use ($session) {
            Runner::assertSame($req->session(), $session);
            Runner::assertSame('abc123', $session->getId());
            Runner::assertSame(64, strlen($req->csrfToken()), 'token must be 64 hex chars');
            return Response::make('ok');
        });
    },

    'StartSession save() writes session file after next' => function () use ($app) {
        $sessionPath = storage_path('framework/sessions');
        recursive_rmdir($sessionPath);
        $session = new Session($sessionPath);
        $app->getContainer()->instance('session', $session);

        $_COOKIE = [];
        reset_superglobals();
        $request = new Request();

        $mw = new \Mova\Http\Middleware\StartSession();
        $mw->handle($request, function (Request $req) use ($session) {
            $session->put('test_key', 'test_val');
            return Response::make('ok');
        });

        $file = $sessionPath . '/' . $session->getId() . '.sess';
        Runner::assertFileExists($file);
        $content = file_get_contents($file);
        Runner::assertStringContains('test_val', $content);

        // cleanup
        recursive_rmdir($sessionPath);
    },

    'VerifyCsrfToken GET (read) is skipped' => function () use ($app) {
        $sessionPath = storage_path('framework/sessions');
        $session = new Session($sessionPath);
        $session->setId('csrf-fixed-id');
        $session->start();
        $app->getContainer()->instance('session', $session);

        $mw = new \Mova\Http\Middleware\VerifyCsrfToken();

        reset_superglobals();
        $req = new Request();
        $req->setSession($session);

        $resp = $mw->handle($req, fn () => Response::make('ok'));
        Runner::assertSame(200, $resp->getStatusCode());
    },

    'VerifyCsrfToken POST without token -> 419' => function () use ($app) {
        $sessionPath = storage_path('framework/sessions');
        $session = new Session($sessionPath);
        $session->setId('csrf-fixed-id2');
        $session->start();
        $app->getContainer()->instance('session', $session);

        $mw = new \Mova\Http\Middleware\VerifyCsrfToken();

        reset_superglobals();
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $req = new Request();
        $req->setSession($session);

        $resp = $mw->handle($req, fn () => Response::make('ok'));
        Runner::assertSame(419, $resp->getStatusCode());
        Runner::assertStringContains('CSRF', $resp->getContent());
    },

    'VerifyCsrfToken POST with valid token -> continues' => function () use ($app) {
        $sessionPath = storage_path('framework/sessions');
        $session = new Session($sessionPath);
        $session->setId('csrf-fixed-id3');
        $session->start();
        $app->getContainer()->instance('session', $session);

        $mw = new \Mova\Http\Middleware\VerifyCsrfToken();
        $token = $session->token();

        reset_superglobals();
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['_token'] = $token;
        $req = new Request();
        $req->setSession($session);

        $resp = $mw->handle($req, fn () => Response::make('ok'));
        Runner::assertSame(200, $resp->getStatusCode());
    },

    'VerifyCsrfToken POST token via header X-CSRF-TOKEN' => function () use ($app) {
        $sessionPath = storage_path('framework/sessions');
        $session = new Session($sessionPath);
        $session->setId('csrf-fixed-id4');
        $session->start();
        $app->getContainer()->instance('session', $session);

        $mw = new \Mova\Http\Middleware\VerifyCsrfToken();
        $token = $session->token();

        reset_superglobals();
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_X_CSRF_TOKEN'] = $token;
        $req = new Request();
        $req->setSession($session);

        $resp = $mw->handle($req, fn () => Response::make('ok'));
        Runner::assertSame(200, $resp->getStatusCode());
    },
];

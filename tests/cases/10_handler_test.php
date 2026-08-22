<?php

/**
 * Case: Exceptions & Error Handler
 *
 * Tests HttpException status/message, Handler render 404/419/422,
 * ValidationException → redirect back + flash, development 500 detail.
 */

use Mova\Exceptions\Handler;
use Mova\Exceptions\HttpException;
use Mova\Http\Response;
use Mova\Tests\Runner;
use Mova\Validation\ValidationException;
use Mova\Validation\Validator;

$app = app_boot(false);

return [
    'HttpException default message' => function () {
        $e = new HttpException(404);
        Runner::assertSame('Not Found', $e->getMessage());
    },

    'HttpException statusCode' => function () {
        $e = new HttpException(404);
        Runner::assertSame(404, $e->getStatusCode());
    },

    'HttpException custom message' => function () {
        $e = new HttpException(403, 'Access denied');
        Runner::assertSame('Access denied', $e->getMessage());
        Runner::assertSame(403, $e->getStatusCode());
    },

    'Handler render 404 -> status 404 + body contains code' => function () {
        reset_superglobals();
        $request = new \Mova\Http\Request();
        $handler = new Handler();
        $resp = $handler->render($request, new HttpException(404));

        Runner::assertInstanceOf(Response::class, $resp);
        Runner::assertSame(404, $resp->getStatusCode());
        Runner::assertStringContains('404', $resp->getContent());
    },

    'Handler render 419 -> status 419' => function () {
        reset_superglobals();
        $request = new \Mova\Http\Request();
        $handler = new Handler();
        $resp = $handler->render($request, new HttpException(419));

        Runner::assertSame(419, $resp->getStatusCode());
    },

    'Handler render 422 HttpException' => function () {
        reset_superglobals();
        $request = new \Mova\Http\Request();
        $handler = new Handler();
        $resp = $handler->render($request, new HttpException(422));

        Runner::assertSame(422, $resp->getStatusCode());
    },

    'Handler render ValidationException -> redirect back (302)' => function () {
        $sessionPath = storage_path('framework/sessions');
        recursive_rmdir($sessionPath);
        $session = new \Mova\Http\Session\Session($sessionPath);
        $session->setId('handler-test');
        $session->start();

        reset_superglobals();
        $request = new \Mova\Http\Request();
        $request->setSession($session);

        $validator = new Validator(['', ''], ['a' => 'required']);
        $e = new ValidationException($validator);

        $handler = new Handler();
        $resp = $handler->render($request, $e);

        Runner::assertSame(302, $resp->getStatusCode());
        Runner::assertArrayHasKey('Location', $resp->getHeaders());
        Runner::assertSame('/', $resp->getHeaders()['Location']);

        // flash _errors + old input stored in session
        Runner::assertArrayHasKey('_errors', $session->get('_flash') ?? []);
        recursive_rmdir($sessionPath);
    },

    'Handler render generic exception dev -> 500 + message' => function () {
        reset_superglobals();
        $request = new \Mova\Http\Request();
        $handler = new Handler();
        $resp = $handler->render($request, new \RuntimeException('An error occurred in test'));

        Runner::assertSame(500, $resp->getStatusCode());
        Runner::assertStringContains('An error occurred', $resp->getContent());
    },

    'Handler render Production -> 500 Server Error without detail' => function () {
        putenv('APP_ENV=production');
        $_ENV['APP_ENV'] = 'production';
        putenv('APP_DEBUG=false');
        $_ENV['APP_DEBUG'] = 'false';

        reset_superglobals();
        $request = new \Mova\Http\Request();
        $handler = new Handler();
        $resp = $handler->render($request, new \RuntimeException('Secret Detail'));

        Runner::assertSame(500, $resp->getStatusCode());
        Runner::assertStringContains('Server Error', $resp->getContent());
        Runner::assertStringNotContainsString('Secret Detail', $resp->getContent());

        putenv('APP_ENV=local');
        $_ENV['APP_ENV'] = 'local';
        putenv('APP_DEBUG=true');
        $_ENV['APP_DEBUG'] = 'true';
    },

    'Response::abort() status response' => function () {
        $resp = Response::abort(403);
        Runner::assertSame(403, $resp->getStatusCode());
        Runner::assertStringContains('403', $resp->getContent());
    },

    'Response::notFound() 404' => function () {
        $resp = Response::notFound();
        Runner::assertSame(404, $resp->getStatusCode());
    },

    'Response::redirect() + json()' => function () {
        $resp = Response::redirect('/home', 301);
        Runner::assertSame(301, $resp->getStatusCode());
        Runner::assertSame('/home', $resp->getHeaders()['Location']);

        $json = Response::json(['ok' => true], 201);
        Runner::assertSame(201, $json->getStatusCode());
        Runner::assertSame('{"ok":true}', $json->getContent());
        Runner::assertSame('application/json', $json->getHeaders()['Content-Type']);
    },
];

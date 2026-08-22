<?php

namespace Mova\Http\Middleware;

use Mova\Http\Request;
use Mova\Http\Response;
use Mova\Http\Session\Session;

class StartSession implements Middleware
{
    public function handle(Request $request, callable $next): Response
    {
        /** @var Session $session */
        $session = app('session');

        $sessionId = $_COOKIE['mova_session'] ?? null;

        if ($sessionId) {
            $session->setId($sessionId);
        }

        $session->start();
        $request->setSession($session);

        $response = $next($request);

        // Sync the cookie to the (possibly regenerated) session id so a new
        // session created mid-request (e.g. login/logout) persists.
        if (!isset($_COOKIE['mova_session']) || $_COOKIE['mova_session'] !== $session->getId()) {
            setcookie('mova_session', $session->getId(), 0, '/', '', false, true);
        }

        $session->save();

        return $response;
    }
}

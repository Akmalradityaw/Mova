<?php

namespace App\Http\Middleware;

use Mova\Http\Middleware\Middleware;
use Mova\Http\Request;
use Mova\Http\Response;

class AuthMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (auth()->guest()) {
            return Response::redirect(route('login'));
        }

        return $next($request);
    }
}

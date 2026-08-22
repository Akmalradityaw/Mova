<?php

namespace App\Http\Middleware;

use Mova\Http\Middleware\Middleware;
use Mova\Http\Request;
use Mova\Http\Response;

class GuestMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (auth()->check()) {
            return Response::redirect(route('dashboard'));
        }

        return $next($request);
    }
}

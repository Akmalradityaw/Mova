<?php

namespace App\Http\Middleware;

use Mova\Http\Middleware\Middleware;
use Mova\Http\Request;
use Mova\Http\Response;

class WebMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): Response
    {
        return $next($request);
    }
}

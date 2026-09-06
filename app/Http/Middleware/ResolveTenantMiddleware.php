<?php

namespace App\Http\Middleware;

use Mova\Http\Middleware\Middleware;
use Mova\Http\Request;
use Mova\Http\Response;

class ResolveTenantMiddleware implements Middleware
{
    /**
     * Resolve the tenant for this request (opt-in via the 'tenant'
     * route middleware alias). No-op when multi-tenancy is disabled.
     */
    public function handle(Request $request, callable $next): Response
    {
        app('tenant')->resolve($request);

        return $next($request);
    }
}

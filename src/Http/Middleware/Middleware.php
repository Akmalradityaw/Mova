<?php

namespace Mova\Http\Middleware;

use Mova\Http\Request;
use Mova\Http\Response;

interface Middleware
{
    /**
     * Handle the request. The Stack may forward extra route parameters
     * (e.g. `role:admin,editor`) after $next — PHP ignores surplus
     * arguments, so middleware needing them declares
     * handle(Request $request, callable $next, string ...$params).
     */
    public function handle(Request $request, callable $next): Response;
}

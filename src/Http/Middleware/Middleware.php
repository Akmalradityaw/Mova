<?php

namespace Mova\Http\Middleware;

use Mova\Http\Request;
use Mova\Http\Response;

interface Middleware
{
    public function handle(Request $request, callable $next): Response;
}

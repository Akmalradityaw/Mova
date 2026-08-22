<?php

namespace Mova\Http\Middleware;

use Mova\Http\Request;
use Mova\Http\Response;

class VerifyCsrfToken implements Middleware
{
    protected array $except = [];

    public function handle(Request $request, callable $next): Response
    {
        if ($this->isReading($request) || $this->isExempt($request)) {
            return $next($request);
        }

        $token = $request->input('_token')
            ?? $request->header('X-CSRF-TOKEN')
            ?? $request->header('X-Csrf-Token');

        $session = $request->session();

        if (!$token || !$session || !$session->validateToken($token)) {
            return Response::make('CSRF token mismatch.', 419);
        }

        return $next($request);
    }

    protected function isReading(Request $request): bool
    {
        return in_array($request->method(), ['GET', 'HEAD', 'OPTIONS']);
    }

    protected function isExempt(Request $request): bool
    {
        foreach ($this->except as $path) {
            if (str_starts_with($request->uri(), '/' . ltrim($path, '/'))) {
                return true;
            }
        }

        return false;
    }
}

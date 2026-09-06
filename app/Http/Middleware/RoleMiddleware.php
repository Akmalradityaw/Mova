<?php

namespace App\Http\Middleware;

use Mova\Http\Middleware\Middleware;
use Mova\Http\Request;
use Mova\Http\Response;

class RoleMiddleware implements Middleware
{
    /**
     * Allow the request when the user has any of the given roles.
     * Usage: Route::group(['middleware' => ['auth', 'role:admin,editor']], ...).
     */
    public function handle(Request $request, callable $next, string ...$roles): Response
    {
        if (auth()->guest()) {
            return Response::redirect(route('login'));
        }

        foreach ($roles as $role) {
            if (auth()->hasRole(trim($role))) {
                return $next($request);
            }
        }

        return Response::abort(403);
    }
}

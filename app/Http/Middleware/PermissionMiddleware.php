<?php

namespace App\Http\Middleware;

use Mova\Http\Middleware\Middleware;
use Mova\Http\Request;
use Mova\Http\Response;

class PermissionMiddleware implements Middleware
{
    /**
     * Allow the request when the user has any of the given permissions.
     * Usage: Route::group(['middleware' => ['auth', 'can:posts.edit']], ...).
     */
    public function handle(Request $request, callable $next, string ...$permissions): Response
    {
        if (auth()->guest()) {
            return Response::redirect(route('login'));
        }

        foreach ($permissions as $permission) {
            if (auth()->can(trim($permission))) {
                return $next($request);
            }
        }

        return Response::abort(403);
    }
}

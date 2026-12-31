<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Keeps each part of the admin to the accounts allowed into it. "owner" means the owner alone. */
class AllowArea
{
    public function handle(Request $request, Closure $next, string $area)
    {
        abort_unless($request->user()->allows($area), 403, 'Your account does not include this page. Ask the owner if you need it.');

        return $next($request);
    }
}

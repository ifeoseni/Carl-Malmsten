<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireMfa
{
    public function handle(Request $request, Closure $next)
    {
        if (config('security.require_mfa')
            && ! $request->user()->two_factor_confirmed_at
            && ! $request->routeIs('admin.profile*', 'admin.mfa.*')) {
            return redirect()->route('admin.profile')->with('success', 'Set up two-step sign-in to continue.');
        }

        return $next($request);
    }
}

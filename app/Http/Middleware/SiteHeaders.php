<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** One canonical HTTPS address in production, plus basic security headers everywhere. */
class SiteHeaders
{
    public function handle(Request $request, Closure $next)
    {
        if (app()->isProduction() && ! $request->is('up')) {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST);

            if (! $request->isSecure() || $request->getHost() !== $host) {
                return redirect()->away('https://'.$host.$request->getRequestUri(), 301);
            }
        }

        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if (app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}

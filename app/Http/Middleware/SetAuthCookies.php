<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetAuthCookies
{
    /**
     * Handle an incoming request.
     *
     * Read the access token from the cookie and set it in the Authorization header
     * for Passport to authenticate the request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie('access_token');

        if ($token) {
            $request->headers->set('Authorization', 'Bearer ' . $token);
            // Log for debugging (remove in production)
            \Log::debug('SetAuthCookies: Token found and set in Authorization header');
        } else {
            \Log::debug('SetAuthCookies: No access_token cookie found', [
                'cookies' => $request->cookies->all(),
                'headers' => $request->headers->all()
            ]);
        }

        return $next($request);
    }
}

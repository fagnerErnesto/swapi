<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to clear legacy session cookies that may conflict with current session.
 * 
 * This prevents CSRF token mismatches when session cookie names have changed.
 */
class ClearLegacyCookies
{
    /**
     * Legacy cookie names that should be cleared if present.
     */
    protected array $legacyCookies = [
        'lawn-app-session',
        'lawnstarter-app-session',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        
        $currentSessionCookie = config('session.cookie');
        
        // Check if any legacy cookies are present and clear them
        foreach ($this->legacyCookies as $legacyCookie) {
            // Don't clear if it's the current session cookie name
            if ($legacyCookie === $currentSessionCookie) {
                continue;
            }
            
            if ($request->hasCookie($legacyCookie)) {
                $response->headers->setCookie(
                    cookie()->forget($legacyCookie)
                );
            }
        }

        return $response;
    }
}

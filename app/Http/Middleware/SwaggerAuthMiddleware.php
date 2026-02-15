<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class SwaggerAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Allows access to Swagger documentation if:
     * 1. User provides a valid Bearer token in Authorization header, OR
     * 2. User provides valid credentials via Basic Auth
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check for Bearer token in Authorization header
        if ($request->bearerToken()) {
            try {
                // Validate the token using Passport API guard
                $user = auth('api')->user();
                if ($user) {
                    auth()->setUser($user);
                    return $next($request);
                }
            } catch (\Exception $e) {
                // Token validation failed, continue to check Basic Auth
            }
        }

        // Check for Basic Auth credentials
        $email = $request->getUser();
        $password = $request->getPassword();

        if ($email && $password) {
            // Find user by email and validate password directly
            $user = User::where('email', $email)->first();
            if ($user && Hash::check($password, $user->password)) {
                auth()->setUser($user);
                return $next($request);
            }
        }

        // No valid authentication found - return 401 with Basic Auth challenge
        return response()->json([
            'message' => 'Authentication required to access API documentation.',
            'hint' => 'Use Basic Auth with your email and password, or include a Bearer token in the Authorization header.',
        ], 401, ['WWW-Authenticate' => 'Basic realm="API Documentation"']);
    }
}

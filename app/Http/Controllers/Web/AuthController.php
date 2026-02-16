<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Web Authentication Controller
 * 
 * Handles user authentication flows for the web interface using Inertia.js
 * and session-based authentication. This controller manages:
 * - Registration: Allow new users to create accounts
 * - Login: Authenticate existing users with credentials
 * - Logout: Securely end user sessions
 * 
 * All authentication operations use the 'web' guard for session-based auth.
 * Form validation is handled via RegisterRequest and LoginRequest form requests.
 * 
 * @package App\Http\Controllers\Web
 */
class AuthController extends Controller
{
    /**
     * Display the registration form
     * 
     * Renders the registration page where guest users can create new accounts.
     * Authenticated users are automatically redirected away via guest middleware.
     * 
     * @return Response Inertia response rendering Auth/Register component
     */
    public function showRegister(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle user registration
     * 
     * Creates a new user account with validated data and automatically logs in
     * the newly created user. Password is automatically hashed via model cast.
     * 
     * Validation rules (enforced by RegisterRequest):
     * - name: required, string, max 255 chars, letters/spaces/hyphens/apostrophes only
     * - email: required, valid email, max 255 chars, unique in users table
     * - password: required, string, min 8 chars, must match confirmation
     * - password_confirmation: required, string
     * 
     * @param RegisterRequest $request Validated registration request
     * @return RedirectResponse Redirects to home page after successful registration
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Create new user account
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'], // Auto-hashed by model cast
        ]);

        // Log in the newly created user using web (session) guard
        Auth::guard('web')->login($user);

        // Redirect to home page
        return redirect()->route('home');
    }

    /**
     * Display the login form
     * 
     * Renders the login page where users can authenticate with email and password.
     * Authenticated users are automatically redirected away via guest middleware.
     * 
     * @return Response Inertia response rendering Auth/Login component
     */
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Handle user login
     * 
     * Authenticates a user with the provided credentials and establishes a session.
     * Session is regenerated on successful login to prevent session fixation attacks.
     * 
     * Validation rules (enforced by LoginRequest):
     * - email: required, valid email format
     * - password: required, string
     * 
     * @param LoginRequest $request Validated login request
     * @return RedirectResponse Redirects to intended page (or home) on success, 
     *                          back to login form with errors on failure
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        // Attempt to authenticate the user using web guard (session-based)
        if (Auth::guard('web')->attempt($credentials)) {
            // Regenerate session to prevent fixation attacks
            $request->session()->regenerate();

            // Redirect to home page
            return redirect()->intended(route('home'));
        }

        // Authentication failed - return with error
        return back()->withErrors([
            'email' => 'These credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Handle user logout
     * 
     * Securely ends the user's session by:
     * 1. Logging out the user (clears authentication state)
     * 2. Invalidating the session (prevents session reuse)
     * 3. Regenerating CSRF token (prevents CSRF attacks on new session)
     * 
     * This follows Laravel security best practices for logout handling.
     * 
     * @param Request $request Current HTTP request
     * @return RedirectResponse Redirects to home page after logout
     */
    public function logout(Request $request): RedirectResponse
    {
        // Log out the authenticated user using web guard (session)
        Auth::guard('web')->logout();

        // Invalidate the current session to prevent reuse
        $request->session()->invalidate();

        // Regenerate CSRF token to prevent CSRF attacks on new session
        $request->session()->regenerateToken();

        // Get the session cookie name
        $sessionCookie = config('session.cookie');
        
        // Clear session and XSRF cookies to prevent stale token issues
        $response = redirect()->route('home');
        $response->withCookie(cookie()->forget($sessionCookie));
        $response->withCookie(cookie()->forget('XSRF-TOKEN'));
        
        // Clear any legacy session cookie names that might be conflicting
        $legacyCookies = ['lawn-app-session', 'lawnstarter-app-session'];
        foreach ($legacyCookies as $legacyCookie) {
            $response->withCookie(cookie()->forget($legacyCookie));
        }

        return $response;
    }
}

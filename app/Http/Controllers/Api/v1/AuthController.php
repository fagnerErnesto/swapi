<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Authentication Controller
 * 
 * Handles token-based authentication for API routes
 * Note: Web authentication uses session-based auth in Web\AuthController
 */
class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService
    ) {}

    /**
     * Handle user registration via API
     */
    public function register(Request $request): JsonResponse
    {
        // Implementation pending - API authentication feature
        return response()->json(['message' => 'API registration not yet implemented'], 501);
    }

    /**
     * Handle user login via API
     */
    public function login(Request $request): JsonResponse
    {
        // Implementation pending - API authentication feature
        return response()->json(['message' => 'API login not yet implemented'], 501);
    }

    /**
     * Handle user logout via API
     */
    public function logout(Request $request): JsonResponse
    {
        // Implementation pending - API authentication feature
        return response()->json(['message' => 'API logout not yet implemented'], 501);
    }

    /**
     * Get current authenticated user
     */
    public function getCurrentUser(Request $request): JsonResponse
    {
        // Implementation pending - API authentication feature
        return response()->json(['message' => 'API user endpoint not yet implemented'], 501);
    }
}

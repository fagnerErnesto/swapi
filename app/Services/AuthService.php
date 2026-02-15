<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Create a new user account and generate access token
     *
     * @param array $data User registration data (name, email, password)
     * @return array User and token data
     */
    public function createUser(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // Will be hashed automatically by model cast
        ]);

        $token = $user->createToken('auth_token')->accessToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Authenticate user with credentials and generate access token
     *
     * @param array $credentials Login credentials (email, password)
     * @return array User and token data
     * @throws ValidationException
     */
    public function authenticateUser(array $credentials): array
    {
        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials'],
            ]);
        }

        $token = $user->createToken('auth_token')->accessToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Revoke the current user's access token
     *
     * @param User $user Authenticated user
     * @return void
     */
    public function revokeToken(User $user): void
    {
        $user->token()->revoke();
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Handles login and current-token logout for SRS and API > API reference > Auth.
 */
class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Validate credentials without revealing whether an email exists, then issue a Sanctum token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::with('department')->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return $this->error('invalid_credentials', 'Invalid credentials.', 422);
        }

        $token = $user->createToken(($credentials['device_name'] ?? null) ?: 'mobile')->plainTextToken;

        return $this->success([
            'token' => $token,
            'user' => UserResource::make($user)->resolve($request),
        ]);
    }

    /**
     * Revoke the Sanctum token used for SRS and API > API reference > Auth logout.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return $this->unauthorized();
        }

        $token->delete();

        return $this->success(null, 'Logged out.');
    }

    /**
     * Return the authenticated person's profile, department, role, and permission keys.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->success(UserResource::make($request->user()->load('department'))->resolve($request));
    }
}

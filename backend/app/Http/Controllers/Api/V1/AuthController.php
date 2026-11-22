<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * POST /api/v1/auth/login
     * Checks email + password and returns a Sanctum token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::with('role', 'employee')->where('email', $request->email)->first();

        // Same message for "no such email" and "wrong password", so attackers
        // cannot find out which emails exist.
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'The email or password is incorrect.'], 422);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Your account is inactive. Please contact an administrator.'], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken($request->input('device_name', 'pos-web'))->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    /** GET /api/v1/auth/me — the logged-in user. */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('role', 'employee'));
    }

    /** POST /api/v1/auth/logout — deletes the current token. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}

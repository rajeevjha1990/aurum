<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Auth\AurumAuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private AurumAuthService $authService
    ) {}

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|min:8',
        ]);

        $result = $this->authService->attemptLogin(
            $request->email,
            $request->password,
            $request
        );

        if (!$result['success']) {

            return response()->json([
                'status'  => false,
                'reason'  => $result['reason'],
                'message' => match ($result['reason']) {
                    'requires_2fa'      => '2FA required',
                    'account_locked'    => 'Account locked',
                    'account_suspended' => 'Account suspended',
                    'account_banned'    => 'Account banned',
                    default             => 'Invalid credentials',
                }
            ], 200);
        }

        $user = $result['user'];
        $user->tokens()->delete();
        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'status'  => true,
            'message' => 'Login successful',
            'token'   => $token,
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ]
        ]);
    }
public function register(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|min:2|max:100',
        'email' => 'required|email|unique:aurum_users,email',
        'phone' => 'nullable|string|max:20|unique:aurum_users,phone',
        'password' => 'required|string|min:8|confirmed',
    ]);

    $user = $this->authService->register([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'phone' => $validated['phone'] ?? null,
        'password' => $validated['password'],
        'role' => 'user',
    ]);

    return response()->json([
        'status' => true,
        'message' => 'Registration successful',
        'user' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ]
    ]);
}
public function logout(Request $request)
{
    $request->user()->currentAccessToken()?->delete();

    return response()->json([
        'status' => true,
        'message' => 'Logout successful'
    ]);
}
}
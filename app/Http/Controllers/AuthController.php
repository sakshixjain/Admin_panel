<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new user and return an API token.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed', // expects password_confirmation
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // create token (Sanctum)
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Registration successful',
            'user'    => $user,
            'token'   => $token,
        ], 201);
    }

    /**
     * Login user with email + password. Returns API token.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            // consistent error format and 401 status
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        // Optionally revoke existing tokens:
        // $user->tokens()->delete();

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user'    => $user,
            'token'   => $token,
        ], 200);
    }

    /**
     * Logout current token (requires auth:sanctum middleware).
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Not authenticated'], 401);
        }

        // Delete only the current access token (recommended)
        $current = $request->user()->currentAccessToken();
        if ($current) {
            $current->delete();
        } else {
            // fallback: delete all tokens
            $user->tokens()->delete();
        }

        return response()->json(['message' => 'Logged out successfully'], 200);
    }

    /**
     * Optional: return authenticated user's profile (requires auth:sanctum).
     */
    public function profile(Request $request)
    {
        return response()->json($request->user(), 200);
    }
}

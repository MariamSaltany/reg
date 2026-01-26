<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthenticatedSessionController extends Controller
{
    /**
     * Login (token-based for React)
     */
    public function store(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = \App\Models\User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

<<<<<<< HEAD
        // Generate the token for the React Frontend to store
=======
        // ✅ Token only (no session needed)
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Logout (token-based)
     */
    public function destroy(Request $request)
    {
<<<<<<< HEAD
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
=======
        // ✅ Delete ONLY the token used in this request (Bearer token)
        if ($request->user() && $request->user()->currentAccessToken()) {
            $request->user()->currentAccessToken()->delete();
        }

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
    }
}

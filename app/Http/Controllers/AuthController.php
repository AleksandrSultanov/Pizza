<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function me()
    {
        return auth('api')->user();
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $token = auth('api')->attempt($credentials);
        if ($token === false) {
            return response()->json([
                'message' => 'Неверная почта или пароль',
            ], 401);
        }
        return response()->json([
            'token' => $token,
        ]);
    }

    public function logout()
    {
        auth('api')->logout();
        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
            'phone' => ['required', 'string', 'max:255', 'unique:users,phone'],
            'address' => ['required', 'string', 'max:255'],
        ]);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'],
            'address' => $data['address'],
        ]);
        return response()->json($user, 201);
    }
}

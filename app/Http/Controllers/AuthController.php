<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;

class AuthController extends Controller
{
    public function me()
    {
        return auth('api')->user();
    }

    public function login(LoginRequest $request)
    {
        $token = auth('api')->attempt($request->validated());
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

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();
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

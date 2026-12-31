<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\Auth\LoginRequest;
use App\Http\Requests\API\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'role_id' => Role::defaultId(),
            'password' => Hash::make($request->password),
        ]);

        return response()->json(['user' => $user]);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        if (Auth::attempt($request->validated())) {
            $user = User::where('email', $request->email)->firstOrFail();
            $token = $user->createToken('token-name');

            return response()->json(['token' => $token->plainTextToken], 200);
        }

        throw ValidationException::withMessages([
            'error' => 'The credentials sent are incorrect.',
        ]);
    }

    public function logout(#[CurrentUser] User $user): JsonResponse
    {
        // desativa apenas do token passado
        $user->currentAccessToken()->delete();

        return response()->json(null, 204);
    }

    public function logoutAllDevices(#[CurrentUser] User $user): JsonResponse
    {
        // desativa todos os tokens do usuário (desloga de web, mobile, etc)
        $user->tokens()->delete();

        return response()->json(null, 204);
    }

    public function user(#[CurrentUser] User $user): JsonResponse
    {
        return response()->json(['user' => $user]);
    }
}

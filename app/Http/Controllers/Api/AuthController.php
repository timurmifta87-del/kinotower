<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends ApiController
{
    /**
     * POST /api/v1/auth/signup
     * Регистрация: создаёт пользователя и возвращает токен.
     */
    public function signup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fio' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email', 'min:4', 'max:50', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:65536'],
            'birthday' => ['required', 'date'],
            'gender_id' => ['required', 'integer', 'exists:genders,id'],
        ]);

        $user = User::create($data); // пароль хешируется кастом 'hashed' в модели

        return response()->json($this->tokenResponse($user), 201);
    }

    /**
     * POST /api/v1/auth/signin
     * Вход по email и паролю, возвращает токен.
     */
    public function signin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'min:4', 'max:50'],
            'password' => ['required', 'string', 'min:6', 'max:65536'],
        ]);

        // удалённые пользователи (SoftDeletes) сюда не попадают
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'status' => 'invalid',
                'message' => 'Wrong email or password',
            ], 401);
        }

        return response()->json($this->tokenResponse($user));
    }

    /**
     * POST /api/v1/auth/signout
     * Удаляет токен текущего сеанса.
     */
    public function signout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['status' => 'success']);
    }

    private function tokenResponse(User $user): array
    {
        return [
            'status' => 'success',
            'token' => $user->createToken('api')->plainTextToken,
            'id' => $user->id,
            'fio' => $user->fio,
        ];
    }
}

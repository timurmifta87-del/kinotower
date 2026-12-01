<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class UserController extends ApiController
{
    /**
     * GET /api/v1/users/{id}
     * Данные пользователя (доступны только самому пользователю).
     */
    public function show(string $id): JsonResponse
    {
        $user = $this->resolveOwnUser($id)
            ->load('gender')
            ->loadCount(['reviews', 'ratings']);

        return response()->json([
            'id' => $user->id,
            'fio' => $user->fio,
            'email' => $user->email,
            'birthday' => $user->birthday?->format('Y-m-d'),
            'gender' => $user->gender
                ? ['id' => $user->gender->id, 'name' => $user->gender->name]
                : null,
            'reviewCount' => $user->reviews_count,
            'ratingCount' => $user->ratings_count,
        ]);
    }

    /**
     * PUT /api/v1/users
     * Обновление своих личных данных.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'fio' => ['required', 'string', 'min:2', 'max:150'],
            'email' => [
                'required', 'email', 'min:4', 'max:50',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'birthday' => ['required', 'date'],
            'gender_id' => ['required', 'integer', 'exists:genders,id'],
        ]);

        $user->update($data);

        return response()->json(['status' => 'success']);
    }

    /**
     * DELETE /api/v1/users
     * Удаление своего аккаунта (мягкое) и всех его токенов.
     */
    public function destroy(Request $request): Response
    {
        $user = $request->user();

        $user->tokens()->delete();
        $user->delete();

        return response()->noContent(); // 204, пустое тело
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

/**
 * Базовый контроллер API: общие помощники для всех эндпоинтов.
 */
abstract class ApiController extends Controller
{
    /**
     * Дата в формате ISO-8601, как в спецификации: 2032-01-31T21:59:35.000Z
     */
    protected function isoDate(?DateTimeInterface $date): ?string
    {
        return $date ? Carbon::instance($date)->utc()->format('Y-m-d\TH:i:s.v\Z') : null;
    }

    /**
     * Ответ с ошибкой {"message": "..."}.
     */
    protected function error(string $message, int $status): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }

    /**
     * Прерывает выполнение и сразу отдаёт ответ с ошибкой.
     */
    protected function abortJson(string $message, int $status): never
    {
        throw new HttpResponseException($this->error($message, $status));
    }

    /**
     * Находит пользователя из адреса {user-id}:
     * 404 "User not found", если его нет;
     * 403 "Forbidden", если это не текущий пользователь (чужие данные недоступны).
     */
    protected function resolveOwnUser(int|string $userId): User
    {
        $user = ctype_digit((string) $userId) ? User::find($userId) : null;

        if (! $user) {
            $this->abortJson('User not found', 404);
        }

        if ($user->id !== request()->user()->id) {
            $this->abortJson('Forbidden', 403);
        }

        return $user;
    }

    /**
     * Краткие данные фильма {id, name} — для отзывов и оценок.
     */
    protected function filmShort($film): ?array
    {
        return $film ? ['id' => $film->id, 'name' => $film->name] : null;
    }
}

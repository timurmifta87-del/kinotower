<?php

namespace App\Http\Controllers\Api;

use App\Models\Rating;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class UserRatingController extends ApiController
{
    /**
     * GET /api/v1/users/{user-id}/ratings
     * Оценки пользователя.
     */
    public function index(string $userId): JsonResponse
    {
        $user = $this->resolveOwnUser($userId);

        $ratings = $user->ratings()
            ->with(['film' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Rating $rating) => $this->ratingData($rating));

        return response()->json(['ratings' => $ratings]);
    }

    /**
     * POST /api/v1/users/{user-id}/ratings
     * Новая оценка фильма (одна оценка на фильм от пользователя).
     */
    public function store(Request $request, string $userId): JsonResponse
    {
        $user = $this->resolveOwnUser($userId);

        $data = $request->validate([
            'film_id' => [
                'required', 'integer',
                Rule::exists('films', 'id')->whereNull('deleted_at'),
            ],
            'ball' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        if ($user->ratings()->where('film_id', $data['film_id'])->exists()) {
            // код 401 — как указано в спецификации
            return response()->json([
                'status' => 'invalid',
                'message' => 'Score exist',
            ], 401);
        }

        $rating = $user->ratings()->create($data);

        return response()->json($this->ratingData($rating->fresh('film')), 201);
    }

    /**
     * DELETE /api/v1/users/{user-id}/ratings/{id}
     * Удаление своей оценки.
     */
    public function destroy(string $userId, string $id): Response|JsonResponse
    {
        $user = $this->resolveOwnUser($userId);

        $rating = ctype_digit($id) ? $user->ratings()->find($id) : null;

        if (! $rating) {
            return $this->error('Rating not found', 404);
        }

        $rating->delete();

        return response()->noContent();
    }

    private function ratingData(Rating $rating): array
    {
        return [
            'id' => $rating->id,
            'film' => $this->filmShort($rating->film),
            'score' => (int) $rating->ball,
            'created_at' => $this->isoDate($rating->created_at),
        ];
    }
}

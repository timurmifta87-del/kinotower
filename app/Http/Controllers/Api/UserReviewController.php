<?php

namespace App\Http\Controllers\Api;

use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class UserReviewController extends ApiController
{
    /**
     * GET /api/v1/users/{user-id}/reviews
     * Отзывы пользователя (и одобренные, и на модерации).
     */
    public function index(string $userId): JsonResponse
    {
        $user = $this->resolveOwnUser($userId);

        $reviews = $user->reviews()
            ->with(['film' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Review $review) => $this->reviewData($review));

        return response()->json(['reviews' => $reviews]);
    }

    /**
     * POST /api/v1/users/{user-id}/reviews
     * Новый отзыв к фильму (попадает на модерацию: is_approved = 0).
     */
    public function store(Request $request, string $userId): JsonResponse
    {
        $user = $this->resolveOwnUser($userId);

        $data = $request->validate([
            'film_id' => [
                'required', 'integer',
                Rule::exists('films', 'id')->whereNull('deleted_at'),
            ],
            'message' => ['required', 'string', 'min:4', 'max:1024'],
        ]);

        $review = $user->reviews()->create([
            'film_id' => $data['film_id'],
            'message' => $data['message'],
            'is_approved' => 0,
        ]);

        return response()->json($this->reviewData($review->fresh('film')), 201);
    }

    /**
     * DELETE /api/v1/users/{user-id}/reviews/{id}
     * Удаление своего отзыва.
     */
    public function destroy(string $userId, string $id): Response|JsonResponse
    {
        $user = $this->resolveOwnUser($userId);

        $review = ctype_digit($id) ? $user->reviews()->find($id) : null;

        if (! $review) {
            return $this->error('Review not found', 404);
        }

        $review->delete();

        return response()->noContent();
    }

    private function reviewData(Review $review): array
    {
        return [
            'id' => $review->id,
            'film' => $this->filmShort($review->film),
            'message' => $review->message,
            'is_approved' => (int) $review->is_approved,
            'created_at' => $this->isoDate($review->created_at),
        ];
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Models\Film;
use App\Models\Review;
use Illuminate\Http\JsonResponse;

class FilmReviewController extends ApiController
{
    /**
     * GET /api/v1/films/{film-id}/reviews
     * Одобренные отзывы к фильму.
     */
    public function index(string $id): JsonResponse
    {
        $film = ctype_digit($id) ? Film::find($id) : null;

        if (! $film) {
            return $this->error('Film not found', 404);
        }

        $reviews = $film->reviews()
            ->where('is_approved', 1)
            ->with(['user' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Review $review) => [
                'id' => $review->id,
                'user' => $review->user
                    ? ['id' => $review->user->id, 'fio' => $review->user->fio]
                    : null,
                'message' => $review->message,
                'created_at' => $this->isoDate($review->created_at),
            ]);

        return response()->json(['reviews' => $reviews]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewFilmController extends Controller
{
    /**
     * Список всех отзывов или отзывов выбранного фильма.
     * ?film_id= — фильм, ?status=pending|approved — статус модерации.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'film_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:pending,approved'],
        ]);

        $film = isset($filters['film_id'])
            ? Film::withTrashed()->find($filters['film_id'])
            : null;

        $reviews = Review::query()
            ->with([
                'film' => fn ($q) => $q->withTrashed(),
                'user' => fn ($q) => $q->withTrashed(),
            ])
            ->when($film, fn ($q) => $q->where('film_id', $film->id))
            ->when(($filters['status'] ?? null) === 'pending', fn ($q) => $q->where('is_approved', 0))
            ->when(($filters['status'] ?? null) === 'approved', fn ($q) => $q->where('is_approved', 1))
            ->orderBy('is_approved')       // сначала неодобренные
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'film' => $film,
            'filters' => $filters,
            'films' => Film::has('reviews')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Одобрение отзыва.
     */
    public function approved(Review $review): RedirectResponse
    {
        $review->update(['is_approved' => 1]);

        return back()->with('success', 'Отзыв одобрен.');
    }

    /**
     * Удаление отзыва (мягкое — SoftDeletes).
     */
    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Отзыв удалён.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Rating;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RatingFilmController extends Controller
{
    /**
     * Список всех оценок или оценок выбранного фильма (?film_id=).
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'film_id' => ['nullable', 'integer'],
        ]);

        $film = isset($filters['film_id'])
            ? Film::withTrashed()->find($filters['film_id'])
            : null;

        $query = Rating::query()
            ->when($film, fn ($q) => $q->where('film_id', $film->id));

        // Сводка считается по тем же условиям, что и список
        $summary = (clone $query)
            ->selectRaw('COUNT(*) as total, AVG(ball) as avg_ball')
            ->first();

        $ratings = $query
            ->with([
                'film' => fn ($q) => $q->withTrashed(),
                'user' => fn ($q) => $q->withTrashed(),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.ratings.index', [
            'ratings' => $ratings,
            'film' => $film,
            'summary' => $summary,
            'films' => Film::has('ratings')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Удаление оценки.
     */
    public function destroy(Rating $rating): RedirectResponse
    {
        $rating->delete();

        return back()->with('success', 'Оценка удалена.');
    }
}

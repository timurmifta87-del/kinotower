<?php

namespace App\Http\Controllers\Api;

use App\Models\Film;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FilmController extends ApiController
{
    /** Поля сортировки из запроса => колонки в запросе к БД */
    private const SORT_COLUMNS = [
        'name' => 'name',
        'year' => 'year_of_issue',
        'rating' => 'ratings_avg_ball', // среднее по оценкам (withAvg)
    ];

    /**
     * GET /api/v1/films
     * Список фильмов с поиском, пагинацией, фильтрацией и сортировкой.
     */
    public function index(Request $request): JsonResponse
    {
        $params = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'size' => ['nullable', 'integer', 'min:1'],
            'sortBy' => ['nullable', 'in:name,year,rating'],
            'sortDir' => ['nullable', 'in:asc,desc'],
            'category' => ['nullable', 'integer', 'min:0'],
            'country' => ['nullable', 'integer', 'min:0'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $page = (int) ($params['page'] ?? 1);
        $size = (int) ($params['size'] ?? 10);
        $sortBy = $params['sortBy'] ?? 'name';
        $sortDir = $params['sortDir'] ?? 'asc';
        $category = (int) ($params['category'] ?? 0); // 0 — без фильтра
        $country = (int) ($params['country'] ?? 0);   // 0 — без фильтра
        $search = $params['search'] ?? null;

        $paginator = $this->baseQuery()
            ->when($category > 0, fn (Builder $q) => $q->whereHas('categories',
                fn (Builder $c) => $c->where('categories.id', $category)))
            ->when($country > 0, fn (Builder $q) => $q->where('country_id', $country))
            ->when($search, fn (Builder $q) => $q->where('name', 'like', '%' . $search . '%'))
            ->orderBy(self::SORT_COLUMNS[$sortBy], $sortDir)
            ->orderBy('id') // одинаковые значения — в стабильном порядке
            ->paginate($size, ['*'], 'page', $page);

        $films = $paginator->getCollection()->map(fn (Film $film) => $this->filmData($film));

        return response()->json([
            'page' => $page,
            'size' => $films->count(),    // фактический размер страницы
            'total' => $paginator->total(), // всего фильмов по фильтру
            'films' => $films->values(),
        ]);
    }

    /**
     * GET /api/v1/films/{id}
     */
    public function show(string $id): JsonResponse
    {
        $film = ctype_digit($id) ? $this->baseQuery()->find($id) : null;

        if (! $film) {
            return $this->error('Film not found', 404);
        }

        return response()->json($this->filmData($film));
    }

    /**
     * Запрос фильмов со страной, жанрами, средней оценкой и числом отзывов.
     */
    private function baseQuery(): Builder
    {
        return Film::query()
            ->with(['country', 'categories'])
            ->withAvg('ratings', 'ball')
            // считаем только одобренные отзывы — их видят пользователи
            ->withCount(['reviews' => fn (Builder $q) => $q->where('is_approved', 1)]);
    }

    /**
     * Фильм в формате ответа API.
     */
    private function filmData(Film $film): array
    {
        return [
            'id' => $film->id,
            'name' => $film->name,
            'duration' => (int) $film->duration,
            'year_of_issue' => (int) $film->year_of_issue,
            'age' => (int) $film->age,
            'link_img' => $film->link_img,
            'link_kinopoisk' => $film->link_kinopoisk,
            'link_video' => $film->link_video,
            'created_at' => $this->isoDate($film->created_at),
            'country' => $film->country
                ? ['id' => $film->country->id, 'name' => $film->country->name]
                : null,
            'categories' => $film->categories
                ->sortBy('id')
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])
                ->values(),
            'ratingAvg' => round((float) $film->ratings_avg_ball, 1),
            'reviewCount' => (int) $film->reviews_count,
        ];
    }
}

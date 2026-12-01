<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Film;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Жанры фильма (таблица categories_films).
 * Вложенный ресурс: /admin/films/{film}/categories
 */
class CategoryFilmController extends Controller
{
    /**
     * Список жанров выбранного фильма.
     */
    public function index(Film $film): View
    {
        $film->load(['categories.parent', 'country']);

        return view('admin.films.categories.index', compact('film'));
    }

    /**
     * Форма добавления жанра к фильму.
     */
    public function create(Film $film): View
    {
        return view('admin.films.categories.create', [
            'film' => $film,
            'categories' => $this->availableCategories($film),
        ]);
    }

    /**
     * Добавление жанра к фильму.
     */
    public function store(Request $request, Film $film): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => [
                'required', 'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
                // жанр ещё не привязан к этому фильму
                Rule::unique('categories_films', 'category_id')->where('film_id', $film->id),
            ],
        ], [
            'category_id.required' => 'Выберите жанр.',
            'category_id.exists' => 'Выбранный жанр не найден.',
            'category_id.unique' => 'Этот жанр уже добавлен к фильму.',
        ]);

        $film->categories()->attach($data['category_id']);

        $name = Category::find($data['category_id'])->name;

        return redirect()->route('admin.films.categories.index', $film)
            ->with('success', "Жанр «{$name}» добавлен к фильму.");
    }

    /**
     * Удаление жанра у фильма (удаляется только связь, сам жанр остаётся).
     */
    public function destroy(Film $film, Category $category): RedirectResponse
    {
        $film->categories()->detach($category->id);

        return redirect()->route('admin.films.categories.index', $film)
            ->with('success', "Жанр «{$category->name}» убран у фильма.");
    }

    /**
     * Жанры, которых у фильма ещё нет, сгруппированные по родительскому жанру.
     */
    private function availableCategories(Film $film)
    {
        $attached = $film->categories()->pluck('categories.id');

        return Category::whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->whereNotIn('id', $attached)->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->map(function (Category $root) use ($attached) {
                $root->setAttribute('is_attached', $attached->contains($root->id));

                return $root;
            })
            ->filter(fn (Category $root) => ! $root->is_attached || $root->children->isNotEmpty());
    }
}

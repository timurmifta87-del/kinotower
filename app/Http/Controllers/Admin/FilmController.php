<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FilmController extends Controller
{
    /** Возрастные ограничения, доступные в форме */
    public const AGES = [0, 6, 12, 16, 18];

    /**
     * Список фильмов с фильтрацией по стране и жанру и пагинацией.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'country_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
        ]);

        $films = Film::with(['country', 'categories'])
            ->withCount('reviews')
            ->withAvg('ratings', 'ball')
            ->when($filters['search'] ?? null,
                fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->when($filters['country_id'] ?? null,
                fn ($q, $countryId) => $q->where('country_id', $countryId))
            ->when($filters['category_id'] ?? null,
                fn ($q, $categoryId) => $q->whereHas('categories',
                    fn ($c) => $c->where('categories.id', $categoryId)))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString(); // фильтры сохраняются при переходе по страницам

        return view('admin.films.index', [
            'films' => $films,
            'filters' => $filters,
            'countries' => Country::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    /**
     * Форма добавления фильма.
     */
    public function create(): View
    {
        return view('admin.films.form', $this->formData(new Film()));
    }

    /**
     * Сохранение нового фильма.
     */
    public function store(Request $request): RedirectResponse
    {
        $film = Film::create($this->validated($request));

        return redirect()->route('admin.films.categories.index', $film)
            ->with('success', "Фильм «{$film->name}» добавлен. Теперь укажите его жанры.");
    }

    /**
     * Форма изменения фильма.
     */
    public function edit(Film $film): View
    {
        return view('admin.films.form', $this->formData($film));
    }

    /**
     * Сохранение изменений фильма.
     */
    public function update(Request $request, Film $film): RedirectResponse
    {
        $film->update($this->validated($request));

        return redirect()->route('admin.films.index')
            ->with('success', "Фильм «{$film->name}» изменён.");
    }

    /**
     * Удаление фильма (мягкое удаление — SoftDeletes).
     */
    public function destroy(Film $film): RedirectResponse
    {
        $film->delete();

        return back()->with('success', "Фильм «{$film->name}» удалён.");
    }

    private function formData(Film $film): array
    {
        return [
            'film' => $film,
            'countries' => Country::orderBy('name')->get(),
            'ages' => self::AGES,
        ];
    }

    /**
     * Валидация данных формы.
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'duration' => ['required', 'integer', 'min:1', 'max:65535'],
            'year_of_issue' => ['required', 'integer', 'min:1901', 'max:' . (date('Y') + 5)],
            'age' => ['required', 'integer', 'in:' . implode(',', self::AGES)],
            'link_img' => ['nullable', 'url', 'max:255'],
            'link_kinopoisk' => ['nullable', 'url', 'max:255'],
            'link_video' => ['required', 'string', 'max:255'],
        ], [
            'name.required' => 'Введите название фильма.',
            'country_id.required' => 'Выберите страну.',
            'country_id.exists' => 'Выбранная страна не найдена.',
            'duration.required' => 'Укажите длительность.',
            'duration.min' => 'Длительность должна быть больше нуля.',
            'year_of_issue.required' => 'Укажите год выпуска.',
            'year_of_issue.min' => 'Год выпуска не раньше 1901.',
            'year_of_issue.max' => 'Слишком поздний год выпуска.',
            'age.in' => 'Выберите возрастное ограничение из списка.',
            'link_img.url' => 'Ссылка на постер должна быть URL-адресом.',
            'link_kinopoisk.url' => 'Ссылка на Кинопоиск должна быть URL-адресом.',
            'link_video.required' => 'Укажите ссылку на видео.',
        ]);
    }
}

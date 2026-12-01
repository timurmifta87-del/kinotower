<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Список жанров.
     */
    public function index(): View
    {
        $categories = Category::with('parent')
            ->withCount(['films', 'children'])
            ->orderByRaw('COALESCE(parent_id, id), parent_id IS NOT NULL, name')
            ->paginate(20);

        return view('admin.categories.index', compact('categories'));
    }

    /**
     * Форма добавления жанра.
     */
    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(),
            'parents' => $this->parentOptions(),
        ]);
    }

    /**
     * Сохранение нового жанра.
     */
    public function store(Request $request): RedirectResponse
    {
        Category::create($this->validated($request));

        return redirect()->route('admin.categories.index')
            ->with('success', 'Жанр добавлен.');
    }

    /**
     * Форма изменения жанра.
     */
    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'parents' => $this->parentOptions($category),
        ]);
    }

    /**
     * Сохранение изменений жанра.
     */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('admin.categories.index')
            ->with('success', 'Жанр изменён.');
    }

    /**
     * Удаление жанра (мягкое удаление — SoftDeletes).
     */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->children()->exists()) {
            return back()->with('error', "Нельзя удалить жанр «{$category->name}»: у него есть подкатегории.");
        }

        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Жанр удалён.');
    }

    /**
     * Жанры, которые можно выбрать родительским
     * (только корневые и не сам редактируемый жанр).
     */
    private function parentOptions(?Category $except = null)
    {
        return Category::whereNull('parent_id')
            ->when($except, fn ($q) => $q->where('id', '!=', $except->id))
            ->orderBy('name')
            ->get();
    }

    /**
     * Валидация данных формы.
     */
    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'parent_id' => array_filter([
                'nullable', 'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
                $category ? Rule::notIn([$category->id]) : null,
            ]),
        ], [
            'name.required' => 'Введите название жанра.',
            'name.max' => 'Название не длиннее 150 символов.',
            'parent_id.exists' => 'Выбранный родительский жанр не найден.',
            'parent_id.not_in' => 'Жанр не может быть родителем самого себя.',
        ]);

        // Жанр, у которого есть подкатегории, нельзя сделать подкатегорией
        if ($category && $data['parent_id'] && $category->children()->exists()) {
            throw ValidationException::withMessages([
                'parent_id' => 'У жанра есть подкатегории — он может быть только корневым.',
            ]);
        }

        return $data;
    }
}

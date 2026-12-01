<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CountryController extends Controller
{
    /**
     * Список стран.
     */
    public function index(): View
    {
        $countries = Country::withCount('films')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.countries.index', compact('countries'));
    }

    /**
     * Форма добавления страны.
     */
    public function create(): View
    {
        return view('admin.countries.form', ['country' => new Country()]);
    }

    /**
     * Сохранение новой страны.
     */
    public function store(Request $request): RedirectResponse
    {
        Country::create($this->validated($request));

        return redirect()->route('admin.countries.index')
            ->with('success', 'Страна добавлена.');
    }

    /**
     * Форма изменения страны.
     */
    public function edit(Country $country): View
    {
        return view('admin.countries.form', compact('country'));
    }

    /**
     * Сохранение изменений страны.
     */
    public function update(Request $request, Country $country): RedirectResponse
    {
        $country->update($this->validated($request, $country));

        return redirect()->route('admin.countries.index')
            ->with('success', 'Страна изменена.');
    }

    /**
     * Удаление страны.
     */
    public function destroy(Country $country): RedirectResponse
    {
        // Страну, к которой привязаны фильмы, удалить нельзя (внешний ключ films.country_id)
        if ($country->films()->withTrashed()->exists()) {
            return back()->with('error', "Нельзя удалить страну «{$country->name}»: к ней привязаны фильмы.");
        }

        $country->delete();

        return redirect()->route('admin.countries.index')
            ->with('success', 'Страна удалена.');
    }

    /**
     * Валидация данных формы.
     */
    private function validated(Request $request, ?Country $country = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                'unique:countries,name' . ($country ? ',' . $country->id : ''),
            ],
        ], [
            'name.required' => 'Введите название страны.',
            'name.max' => 'Название не длиннее 50 символов.',
            'name.unique' => 'Такая страна уже есть.',
        ]);
    }
}

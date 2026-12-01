<?php

namespace App\Http\Controllers\Api;

use App\Models\Country;
use Illuminate\Http\JsonResponse;

class CountryController extends ApiController
{
    /**
     * GET /api/v1/countries
     * Список стран с количеством фильмов.
     */
    public function index(): JsonResponse
    {
        $countries = Country::query()
            ->withCount('films')
            ->orderBy('id')
            ->get()
            ->map(fn (Country $country) => [
                'id' => $country->id,
                'name' => $country->name,
                'filmCount' => $country->films_count,
            ]);

        return response()->json(['countries' => $countries]);
    }
}

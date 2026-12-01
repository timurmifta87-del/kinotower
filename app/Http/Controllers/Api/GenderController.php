<?php

namespace App\Http\Controllers\Api;

use App\Models\Gender;
use Illuminate\Http\JsonResponse;

class GenderController extends ApiController
{
    /**
     * GET /api/v1/genders
     */
    public function index(): JsonResponse
    {
        $genders = Gender::query()
            ->orderBy('id')
            ->get(['id', 'name']);

        return response()->json(['genders' => $genders]);
    }
}

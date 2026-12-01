<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Главная страница админки.
     */
    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'films' => Film::count(),
                'users' => User::count(),
                'categories' => Category::count(),
                'reviews' => Review::where('is_approved', 0)->count(),
            ],
        ]);
    }
}

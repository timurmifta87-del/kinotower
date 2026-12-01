<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Список пользователей.
     * ?status=active (по умолчанию) | deleted | all, ?search=ФИО или email
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:active,deleted,all'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);
        $status = $filters['status'] ?? 'active';

        $users = User::query()
            ->when($status === 'deleted', fn ($q) => $q->onlyTrashed())
            ->when($status === 'all', fn ($q) => $q->withTrashed())
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(fn ($w) => $w->where('fio', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->with('gender')
            ->withCount(['reviews', 'ratings'])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'status' => $status,
            'filters' => $filters,
            'deletedCount' => User::onlyTrashed()->count(),
        ]);
    }

    /**
     * Удаление пользователя (мягкое — SoftDeletes).
     */
    public function destroy(User $user): RedirectResponse
    {
        $user->delete();

        return back()->with('success', "Пользователь «{$user->fio}» удалён.");
    }

    /**
     * Восстановление удалённого пользователя.
     */
    public function restore(User $user): RedirectResponse
    {
        $user->restore();

        return back()->with('success', "Пользователь «{$user->fio}» восстановлен.");
    }
}

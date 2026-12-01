@extends('admin.layouts.app')

@section('title', 'Пользователи')
@section('page-title', 'Пользователи')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Пользователи</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-header p-2">
            {{-- Вкладки: активные / удалённые / все --}}
            <ul class="nav nav-pills float-left">
                @foreach (['active' => 'Активные', 'deleted' => 'Удалённые', 'all' => 'Все'] as $key => $label)
                    <li class="nav-item">
                        <a class="nav-link {{ $status === $key ? 'active' : '' }}"
                           href="{{ route('admin.users.index', array_filter(['status' => $key, 'search' => $filters['search'] ?? null])) }}">
                            {{ $label }}
                            @if ($key === 'deleted' && $deletedCount)
                                <span class="badge badge-danger ml-1">{{ $deletedCount }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            <form action="{{ route('admin.users.index') }}" method="GET" class="float-right form-inline">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="input-group input-group-sm" style="width: 280px">
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                           class="form-control" placeholder="ФИО или email">
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-default"><i class="fas fa-search"></i></button>
                    </div>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            <table class="table table-striped table-hover mb-0">
                <thead>
                <tr>
                    <th style="width: 60px">ID</th>
                    <th>ФИО</th>
                    <th>Email</th>
                    <th>Пол</th>
                    <th>Дата рождения</th>
                    <th>Регистрация</th>
                    <th class="text-center">Отзывов</th>
                    <th class="text-center">Оценок</th>
                    <th style="width: 150px" class="text-right">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($users as $user)
                    <tr class="{{ $user->trashed() ? 'text-muted' : '' }}">
                        <td>{{ $user->id }}</td>
                        <td>
                            {{ $user->fio }}
                            @if ($user->trashed())
                                <span class="badge badge-danger" title="Удалён {{ $user->deleted_at->format('d.m.Y H:i') }}">удалён</span>
                            @endif
                        </td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->gender?->name }}</td>
                        <td>{{ $user->birthday?->format('d.m.Y') ?? '—' }}</td>
                        <td>{{ $user->created_at?->format('d.m.Y') ?? '—' }}</td>
                        <td class="text-center">{{ $user->reviews_count }}</td>
                        <td class="text-center">{{ $user->ratings_count }}</td>
                        <td class="text-right">
                            @if ($user->trashed())
                                <form action="{{ route('admin.users.restore', $user) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="fas fa-trash-restore"></i> Восстановить
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Удалить пользователя «{{ $user->fio }}»?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Удалить
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Пользователи не найдены</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-footer clearfix">
                <div class="float-right">{{ $users->links() }}</div>
            </div>
        @endif
    </div>
@endsection

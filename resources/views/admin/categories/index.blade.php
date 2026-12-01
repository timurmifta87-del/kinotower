@extends('admin.layouts.app')

@section('title', 'Жанры')
@section('page-title', 'Жанры')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Жанры</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Список жанров</h3>
            <div class="card-tools">
                <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Добавить жанр
                </a>
            </div>
        </div>

        <div class="card-body p-0">
            <table class="table table-striped table-hover mb-0">
                <thead>
                <tr>
                    <th style="width: 80px">ID</th>
                    <th>Название</th>
                    <th>Родительский жанр</th>
                    <th style="width: 120px">Фильмов</th>
                    <th style="width: 200px" class="text-right">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $category->id }}</td>
                        <td>
                            @if ($category->parent_id)
                                <span class="text-muted ml-3">&#8627;</span>
                            @endif
                            {{ $category->name }}
                            @if ($category->children_count)
                                <span class="badge badge-secondary ml-1" title="Подкатегорий">{{ $category->children_count }}</span>
                            @endif
                        </td>
                        <td>{{ $category->parent?->name ?? '—' }}</td>
                        <td>{{ $category->films_count }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-info btn-sm">
                                <i class="fas fa-pencil-alt"></i> Изменить
                            </a>
                            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Удалить жанр «{{ $category->name }}»?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="fas fa-trash"></i> Удалить
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Жанров пока нет</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="card-footer clearfix">
                <div class="float-right">{{ $categories->links() }}</div>
            </div>
        @endif
    </div>
@endsection

@extends('admin.layouts.app')

@section('title', 'Жанры фильма')
@section('page-title', "Жанры фильма «{$film->name}»")

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.films.index') }}">Фильмы</a></li>
    <li class="breadcrumb-item active">Жанры фильма</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        {{ $film->name }}
                        <small class="text-muted">({{ $film->country?->name }}, {{ $film->year_of_issue }})</small>
                    </h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.films.categories.create', $film) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Добавить жанр
                        </a>
                    </div>
                </div>

                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                        <tr>
                            <th style="width: 80px">ID</th>
                            <th>Жанр</th>
                            <th>Родительский жанр</th>
                            <th style="width: 140px" class="text-right">Действия</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($film->categories as $category)
                            <tr>
                                <td>{{ $category->id }}</td>
                                <td>{{ $category->name }}</td>
                                <td>{{ $category->parent?->name ?? '—' }}</td>
                                <td class="text-right">
                                    <form action="{{ route('admin.films.categories.destroy', [$film, $category]) }}" method="POST"
                                          onsubmit="return confirm('Убрать жанр «{{ $category->name }}» у фильма?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="fas fa-times"></i> Убрать
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">У фильма пока нет жанров</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="card-footer">
                    <a href="{{ route('admin.films.index') }}" class="btn btn-default">
                        <i class="fas fa-arrow-left"></i> К списку фильмов
                    </a>
                    <a href="{{ route('admin.films.edit', $film) }}" class="btn btn-info float-right">
                        <i class="fas fa-pencil-alt"></i> Изменить фильм
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

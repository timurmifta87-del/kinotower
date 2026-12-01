@extends('admin.layouts.app')

@section('title', 'Фильмы')
@section('page-title', 'Фильмы')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Фильмы</li>
@endsection

@section('content')
    {{-- Фильтр --}}
    <div class="card card-outline card-secondary">
        <div class="card-body pb-1">
            <form action="{{ route('admin.films.index') }}" method="GET" class="row">
                <div class="col-md-4 form-group">
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                           class="form-control" placeholder="Поиск по названию">
                </div>
                <div class="col-md-3 form-group">
                    <select name="country_id" class="form-control">
                        <option value="">Все страны</option>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}" @selected(($filters['country_id'] ?? null) == $country->id)>
                                {{ $country->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <select name="category_id" class="form-control">
                        <option value="">Все жанры</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? null) == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Найти</button>
                    <a href="{{ route('admin.films.index') }}" class="btn btn-default" title="Сбросить фильтр">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Найдено фильмов: {{ $films->total() }}</h3>
            <div class="card-tools">
                <a href="{{ route('admin.films.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Добавить фильм
                </a>
            </div>
        </div>

        <div class="card-body p-0">
            <table class="table table-striped table-hover mb-0">
                <thead>
                <tr>
                    <th style="width: 60px">ID</th>
                    <th style="width: 70px">Постер</th>
                    <th>Название</th>
                    <th>Страна</th>
                    <th>Год</th>
                    <th>Длит.</th>
                    <th>Возраст</th>
                    <th>Жанры</th>
                    <th style="width: 330px" class="text-right">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($films as $film)
                    <tr>
                        <td>{{ $film->id }}</td>
                        <td>
                            @if ($film->link_img)
                                <img src="{{ $film->link_img }}" alt="" style="width: 50px; height: 70px; object-fit: cover"
                                     onerror="this.replaceWith(Object.assign(document.createElement('i'), {className: 'fas fa-film fa-2x text-muted'}))">
                            @else
                                <i class="fas fa-film fa-2x text-muted"></i>
                            @endif
                        </td>
                        <td>
                            <b>{{ $film->name }}</b>
                            @if ($film->link_kinopoisk)
                                <a href="{{ $film->link_kinopoisk }}" target="_blank" title="Кинопоиск" class="ml-1">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            @endif
                        </td>
                        <td>{{ $film->country?->name }}</td>
                        <td>{{ $film->year_of_issue }}</td>
                        <td>{{ $film->duration }} мин</td>
                        <td><span class="badge badge-dark">{{ $film->age }}+</span></td>
                        <td>
                            @forelse ($film->categories as $category)
                                <span class="badge badge-info">{{ $category->name }}</span>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                        </td>
                        <td class="text-right">
                            <a href="{{ route('admin.films.categories.index', $film) }}" class="btn btn-secondary btn-sm">
                                <i class="fas fa-tags"></i> Жанры
                            </a>
                            <a href="{{ route('admin.reviews.index', ['film_id' => $film->id]) }}" class="btn btn-default btn-sm" title="Отзывы">
                                <i class="fas fa-comments"></i> {{ $film->reviews_count }}
                            </a>
                            <a href="{{ route('admin.ratings.index', ['film_id' => $film->id]) }}" class="btn btn-default btn-sm" title="Оценки">
                                <i class="fas fa-star text-warning"></i> {{ $film->ratings_avg_ball ? number_format($film->ratings_avg_ball, 1) : '—' }}
                            </a>
                            <a href="{{ route('admin.films.edit', $film) }}" class="btn btn-info btn-sm" title="Изменить">
                                <i class="fas fa-pencil-alt"></i>
                            </a>
                            <form action="{{ route('admin.films.destroy', $film) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Удалить фильм «{{ $film->name }}»?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Фильмы не найдены</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($films->hasPages())
            <div class="card-footer clearfix">
                <div class="float-right">{{ $films->links() }}</div>
            </div>
        @endif
    </div>
@endsection

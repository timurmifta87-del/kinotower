@extends('admin.layouts.app')

@section('title', 'Отзывы')
@section('page-title', $film ? "Отзывы к фильму «{$film->name}»" : 'Отзывы')

@section('breadcrumbs')
    @if ($film)
        <li class="breadcrumb-item"><a href="{{ route('admin.films.index') }}">Фильмы</a></li>
        <li class="breadcrumb-item"><a href="{{ route('admin.reviews.index') }}">Отзывы</a></li>
        <li class="breadcrumb-item active">{{ $film->name }}</li>
    @else
        <li class="breadcrumb-item active">Отзывы</li>
    @endif
@endsection

@section('content')
    {{-- Фильтр --}}
    <div class="card card-outline card-secondary">
        <div class="card-body pb-1">
            <form action="{{ route('admin.reviews.index') }}" method="GET" class="row">
                <div class="col-md-5 form-group">
                    <select name="film_id" class="form-control">
                        <option value="">Все фильмы</option>
                        @foreach ($films as $f)
                            <option value="{{ $f->id }}" @selected($film?->id == $f->id)>{{ $f->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <select name="status" class="form-control">
                        <option value="">Любой статус</option>
                        <option value="pending" @selected(($filters['status'] ?? null) === 'pending')>На модерации</option>
                        <option value="approved" @selected(($filters['status'] ?? null) === 'approved')>Одобренные</option>
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Показать</button>
                    <a href="{{ route('admin.reviews.index') }}" class="btn btn-default" title="Сбросить фильтр">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Найдено отзывов: {{ $reviews->total() }}</h3>
        </div>

        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    <th style="width: 60px">ID</th>
                    @unless ($film)
                        <th style="width: 200px">Фильм</th>
                    @endunless
                    <th style="width: 180px">Пользователь</th>
                    <th>Отзыв</th>
                    <th style="width: 130px">Дата</th>
                    <th style="width: 120px">Статус</th>
                    <th style="width: 190px" class="text-right">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($reviews as $review)
                    <tr class="{{ $review->is_approved ? '' : 'table-warning' }}">
                        <td>{{ $review->id }}</td>
                        @unless ($film)
                            <td>
                                <a href="{{ route('admin.reviews.index', ['film_id' => $review->film_id]) }}">
                                    {{ $review->film?->name }}
                                </a>
                            </td>
                        @endunless
                        <td>
                            {{ $review->user?->fio }}
                            @if ($review->user?->trashed())
                                <span class="badge badge-secondary">удалён</span>
                            @endif
                        </td>
                        <td style="white-space: pre-line">{{ $review->message }}</td>
                        <td>{{ $review->created_at?->format('d.m.Y H:i') }}</td>
                        <td>
                            @if ($review->is_approved)
                                <span class="badge badge-success">Одобрен</span>
                            @else
                                <span class="badge badge-warning">На модерации</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @unless ($review->is_approved)
                                <form action="{{ route('admin.reviews.approved', $review) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="fas fa-check"></i> Одобрить
                                    </button>
                                </form>
                            @endunless
                            <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Удалить отзыв?')">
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
                        <td colspan="7" class="text-center text-muted py-4">Отзывов нет</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($reviews->hasPages())
            <div class="card-footer clearfix">
                <div class="float-right">{{ $reviews->links() }}</div>
            </div>
        @endif
    </div>
@endsection

@extends('admin.layouts.app')

@section('title', 'Оценки')
@section('page-title', $film ? "Оценки фильма «{$film->name}»" : 'Оценки')

@section('breadcrumbs')
    @if ($film)
        <li class="breadcrumb-item"><a href="{{ route('admin.films.index') }}">Фильмы</a></li>
        <li class="breadcrumb-item"><a href="{{ route('admin.ratings.index') }}">Оценки</a></li>
        <li class="breadcrumb-item active">{{ $film->name }}</li>
    @else
        <li class="breadcrumb-item active">Оценки</li>
    @endif
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8">
            {{-- Фильтр по фильму --}}
            <div class="card card-outline card-secondary">
                <div class="card-body pb-1">
                    <form action="{{ route('admin.ratings.index') }}" method="GET" class="row">
                        <div class="col-md-8 form-group">
                            <select name="film_id" class="form-control">
                                <option value="">Все фильмы</option>
                                @foreach ($films as $f)
                                    <option value="{{ $f->id }}" @selected($film?->id == $f->id)>{{ $f->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Показать</button>
                            <a href="{{ route('admin.ratings.index') }}" class="btn btn-default" title="Сбросить фильтр">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="info-box">
                <span class="info-box-icon bg-warning"><i class="fas fa-star"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Средняя оценка{{ $film ? ' фильма' : '' }}</span>
                    <span class="info-box-number">
                        {{ $summary->total ? number_format($summary->avg_ball, 1, ',', '') : '—' }}
                        <small class="text-muted font-weight-normal">· оценок: {{ $summary->total }}</small>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <table class="table table-striped table-hover mb-0">
                <thead>
                <tr>
                    <th style="width: 60px">ID</th>
                    @unless ($film)
                        <th>Фильм</th>
                    @endunless
                    <th>Пользователь</th>
                    <th style="width: 120px">Оценка</th>
                    <th style="width: 150px">Дата</th>
                    <th style="width: 100px" class="text-right">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($ratings as $rating)
                    <tr>
                        <td>{{ $rating->id }}</td>
                        @unless ($film)
                            <td>
                                <a href="{{ route('admin.ratings.index', ['film_id' => $rating->film_id]) }}">
                                    {{ $rating->film?->name }}
                                </a>
                            </td>
                        @endunless
                        <td>
                            {{ $rating->user?->fio }}
                            @if ($rating->user?->trashed())
                                <span class="badge badge-secondary">удалён</span>
                            @endif
                        </td>
                        <td>
                            @php($color = $rating->ball >= 4 ? 'success' : ($rating->ball >= 3 ? 'warning' : 'danger'))
                            <span class="badge badge-{{ $color }}" style="font-size: 1rem">{{ $rating->ball }}</span>
                        </td>
                        <td>{{ $rating->created_at?->format('d.m.Y H:i') }}</td>
                        <td class="text-right">
                            <form action="{{ route('admin.ratings.destroy', $rating) }}" method="POST"
                                  onsubmit="return confirm('Удалить оценку?')">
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
                        <td colspan="6" class="text-center text-muted py-4">Оценок нет</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($ratings->hasPages())
            <div class="card-footer clearfix">
                <div class="float-right">{{ $ratings->links() }}</div>
            </div>
        @endif
    </div>
@endsection

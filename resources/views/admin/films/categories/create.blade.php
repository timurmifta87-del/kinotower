@extends('admin.layouts.app')

@section('title', 'Добавление жанра к фильму')
@section('page-title', 'Добавление жанра к фильму')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.films.index') }}">Фильмы</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.films.categories.index', $film) }}">Жанры фильма</a></li>
    <li class="breadcrumb-item active">Добавление</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-6">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">Фильм «{{ $film->name }}»</h3>
                </div>

                <form action="{{ route('admin.films.categories.store', $film) }}" method="POST">
                    @csrf

                    <div class="card-body">
                        @if ($categories->isEmpty())
                            <p class="text-muted mb-0">К фильму уже добавлены все жанры.</p>
                        @else
                            <div class="form-group">
                                <label for="category_id">Жанр</label>
                                <select id="category_id" name="category_id"
                                        class="form-control @error('category_id') is-invalid @enderror" autofocus>
                                    <option value="">— выберите жанр —</option>
                                    @foreach ($categories as $root)
                                        @if (! $root->is_attached)
                                            <option value="{{ $root->id }}" @selected(old('category_id') == $root->id)>
                                                {{ $root->name }}
                                            </option>
                                        @endif
                                        @foreach ($root->children as $child)
                                            <option value="{{ $child->id }}" @selected(old('category_id') == $child->id)>
                                                &nbsp;&nbsp;&nbsp;↳ {{ $child->name }}
                                            </option>
                                        @endforeach
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        @endif
                    </div>

                    <div class="card-footer">
                        @if ($categories->isNotEmpty())
                            <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Добавить</button>
                        @endif
                        <a href="{{ route('admin.films.categories.index', $film) }}" class="btn btn-default">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

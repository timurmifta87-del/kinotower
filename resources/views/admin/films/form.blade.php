@extends('admin.layouts.app')

@php($isEdit = $film->exists)

@section('title', $isEdit ? 'Изменение фильма' : 'Новый фильм')
@section('page-title', $isEdit ? 'Изменение фильма' : 'Новый фильм')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.films.index') }}">Фильмы</a></li>
    <li class="breadcrumb-item active">{{ $isEdit ? 'Изменение' : 'Добавление' }}</li>
@endsection

@section('content')
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">{{ $isEdit ? "Фильм «{$film->name}»" : 'Добавление фильма' }}</h3>
        </div>

        <form action="{{ $isEdit ? route('admin.films.update', $film) : route('admin.films.store') }}" method="POST">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="card-body">
                <div class="row">
                    <div class="col-md-8 form-group">
                        <label for="name">Название *</label>
                        <input type="text" id="name" name="name" maxlength="150"
                               value="{{ old('name', $film->name) }}"
                               class="form-control @error('name') is-invalid @enderror" autofocus>
                        @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="col-md-4 form-group">
                        <label for="country_id">Страна *</label>
                        <select id="country_id" name="country_id"
                                class="form-control @error('country_id') is-invalid @enderror">
                            <option value="">— выберите —</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}" @selected(old('country_id', $film->country_id) == $country->id)>
                                    {{ $country->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('country_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="year_of_issue">Год выпуска *</label>
                        <input type="number" id="year_of_issue" name="year_of_issue" min="1901" max="{{ date('Y') + 5 }}"
                               value="{{ old('year_of_issue', $film->year_of_issue) }}"
                               class="form-control @error('year_of_issue') is-invalid @enderror">
                        @error('year_of_issue')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="col-md-4 form-group">
                        <label for="duration">Длительность, мин *</label>
                        <input type="number" id="duration" name="duration" min="1"
                               value="{{ old('duration', $film->duration) }}"
                               class="form-control @error('duration') is-invalid @enderror">
                        @error('duration')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="col-md-4 form-group">
                        <label for="age">Возрастное ограничение *</label>
                        <select id="age" name="age" class="form-control @error('age') is-invalid @enderror">
                            @foreach ($ages as $age)
                                <option value="{{ $age }}" @selected((string) old('age', $film->age) === (string) $age)>{{ $age }}+</option>
                            @endforeach
                        </select>
                        @error('age')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="link_video">Ссылка на видео *</label>
                    <input type="text" id="link_video" name="link_video" maxlength="255"
                           value="{{ old('link_video', $film->link_video) }}"
                           class="form-control @error('link_video') is-invalid @enderror"
                           placeholder="https://...">
                    @error('link_video')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="link_img">Ссылка на постер</label>
                        <input type="url" id="link_img" name="link_img" maxlength="255"
                               value="{{ old('link_img', $film->link_img) }}"
                               class="form-control @error('link_img') is-invalid @enderror"
                               placeholder="https://...jpg">
                        @error('link_img')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="col-md-6 form-group">
                        <label for="link_kinopoisk">Ссылка на Кинопоиск</label>
                        <input type="url" id="link_kinopoisk" name="link_kinopoisk" maxlength="255"
                               value="{{ old('link_kinopoisk', $film->link_kinopoisk) }}"
                               class="form-control @error('link_kinopoisk') is-invalid @enderror"
                               placeholder="https://www.kinopoisk.ru/film/...">
                        @error('link_kinopoisk')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Сохранить</button>
                <a href="{{ route('admin.films.index') }}" class="btn btn-default">Отмена</a>
                @if ($isEdit)
                    <a href="{{ route('admin.films.categories.index', $film) }}" class="btn btn-secondary float-right">
                        <i class="fas fa-tags"></i> Жанры фильма
                    </a>
                @endif
            </div>
        </form>
    </div>
@endsection

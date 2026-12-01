@extends('admin.layouts.app')

@php($isEdit = $category->exists)

@section('title', $isEdit ? 'Изменение жанра' : 'Новый жанр')
@section('page-title', $isEdit ? 'Изменение жанра' : 'Новый жанр')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.categories.index') }}">Жанры</a></li>
    <li class="breadcrumb-item active">{{ $isEdit ? 'Изменение' : 'Добавление' }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-6">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">{{ $isEdit ? "Жанр «{$category->name}»" : 'Добавление жанра' }}</h3>
                </div>

                <form action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST">
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="card-body">
                        <div class="form-group">
                            <label for="name">Название</label>
                            <input type="text" id="name" name="name" maxlength="150"
                                   value="{{ old('name', $category->name) }}"
                                   class="form-control @error('name') is-invalid @enderror"
                                   placeholder="Например, Комедия" autofocus>
                            @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="parent_id">Родительский жанр</label>
                            <select id="parent_id" name="parent_id"
                                    class="form-control @error('parent_id') is-invalid @enderror">
                                <option value="">— нет (корневой жанр) —</option>
                                @foreach ($parents as $parent)
                                    <option value="{{ $parent->id }}"
                                        @selected(old('parent_id', $category->parent_id) == $parent->id)>
                                        {{ $parent->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('parent_id')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                        <a href="{{ route('admin.categories.index') }}" class="btn btn-default">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

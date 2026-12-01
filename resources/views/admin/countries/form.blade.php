@extends('admin.layouts.app')

@php($isEdit = $country->exists)

@section('title', $isEdit ? 'Изменение страны' : 'Новая страна')
@section('page-title', $isEdit ? 'Изменение страны' : 'Новая страна')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.countries.index') }}">Страны</a></li>
    <li class="breadcrumb-item active">{{ $isEdit ? 'Изменение' : 'Добавление' }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-6">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">{{ $isEdit ? "Страна «{$country->name}»" : 'Добавление страны' }}</h3>
                </div>

                <form action="{{ $isEdit ? route('admin.countries.update', $country) : route('admin.countries.store') }}" method="POST">
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="card-body">
                        <div class="form-group">
                            <label for="name">Название</label>
                            <input type="text" id="name" name="name" maxlength="50"
                                   value="{{ old('name', $country->name) }}"
                                   class="form-control @error('name') is-invalid @enderror"
                                   placeholder="Например, Россия" autofocus>
                            @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                        <a href="{{ route('admin.countries.index') }}" class="btn btn-default">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

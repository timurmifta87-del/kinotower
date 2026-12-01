@extends('admin.layouts.app')

@section('title', 'Страны')
@section('page-title', 'Страны')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Страны</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Список стран</h3>
            <div class="card-tools">
                <a href="{{ route('admin.countries.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Добавить страну
                </a>
            </div>
        </div>

        <div class="card-body p-0">
            <table class="table table-striped table-hover mb-0">
                <thead>
                <tr>
                    <th style="width: 80px">ID</th>
                    <th>Название</th>
                    <th style="width: 120px">Фильмов</th>
                    <th style="width: 200px" class="text-right">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($countries as $country)
                    <tr>
                        <td>{{ $country->id }}</td>
                        <td>{{ $country->name }}</td>
                        <td>{{ $country->films_count }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.countries.edit', $country) }}" class="btn btn-info btn-sm">
                                <i class="fas fa-pencil-alt"></i> Изменить
                            </a>
                            <form action="{{ route('admin.countries.destroy', $country) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Удалить страну «{{ $country->name }}»?')">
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
                        <td colspan="4" class="text-center text-muted py-4">Стран пока нет</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($countries->hasPages())
            <div class="card-footer clearfix">
                <div class="float-right">{{ $countries->links() }}</div>
            </div>
        @endif
    </div>
@endsection

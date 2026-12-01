@extends('admin.layouts.app')

@section('title', 'Главная')
@section('page-title', 'Панель управления')

@section('content')
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $stats['films'] }}</h3>
                    <p>Фильмы</p>
                </div>
                <div class="icon"><i class="fas fa-video"></i></div>
                <a href="{{ route('admin.films.index') }}" class="small-box-footer">Подробнее <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $stats['categories'] }}</h3>
                    <p>Жанры</p>
                </div>
                <div class="icon"><i class="fas fa-folder-open"></i></div>
                <a href="{{ route('admin.categories.index') }}" class="small-box-footer">Подробнее <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ $stats['users'] }}</h3>
                    <p>Пользователи</p>
                </div>
                <div class="icon"><i class="fas fa-users"></i></div>
                <a href="{{ route('admin.users.index') }}" class="small-box-footer">Подробнее <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>{{ $stats['reviews'] }}</h3>
                    <p>Отзывы на модерации</p>
                </div>
                <div class="icon"><i class="fas fa-comments"></i></div>
                <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="small-box-footer">Подробнее <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Добро пожаловать, {{ auth('admin')->user()->name }}!</h3>
        </div>
        <div class="card-body">
            Это панель администратора онлайн-кинотеатра <b>KinoTower</b>.
            Через меню слева можно перейти к управлению фильмами, категориями, пользователями и отзывами.
        </div>
    </div>
@endsection

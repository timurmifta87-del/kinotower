<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="{{ route('admin.home') }}" class="brand-link">
        <i class="fas fa-film brand-image ml-3 mt-1" style="opacity:.9"></i>
        <span class="brand-text font-weight-light">KinoTower</span>
    </a>

    <div class="sidebar">
        <!-- Sidebar user panel -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <i class="fas fa-user-shield fa-2x text-light ml-1"></i>
            </div>
            <div class="info">
                <a href="#" class="d-block">{{ auth('admin')->user()->name }}</a>
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                <li class="nav-item">
                    <a href="{{ route('admin.home') }}" class="nav-link {{ request()->routeIs('admin.home') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Панель управления</p>
                    </a>
                </li>

                <li class="nav-header">КОНТЕНТ</li>
                <li class="nav-item">
                    <a href="{{ route('admin.films.index') }}" class="nav-link {{ request()->routeIs('admin.films.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-video"></i>
                        <p>Фильмы</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.categories.index') }}" class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-folder-open"></i>
                        <p>Жанры</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.countries.index') }}" class="nav-link {{ request()->routeIs('admin.countries.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-globe"></i>
                        <p>Страны</p>
                    </a>
                </li>

                <li class="nav-header">ПОЛЬЗОВАТЕЛИ</li>
                <li class="nav-item">
                    <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-users"></i>
                        <p>Пользователи</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.reviews.index') }}" class="nav-link {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-comments"></i>
                        <p>Отзывы</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.ratings.index') }}" class="nav-link {{ request()->routeIs('admin.ratings.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-star"></i>
                        <p>Оценки</p>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</aside>

# KinoTower — админ-панель онлайн-кинотеатра (Laravel 12)

## Запуск

```bash
composer install
cp .env.example .env        # DB_HOST=mysql-8.4, DB_DATABASE=kinotower
php artisan key:generate
# создать БД kinotower в MySQL 8.4 (utf8mb4)
php artisan migrate --seed
php artisan serve
```

Админка: http://127.0.0.1:8000/admin/ (без входа перенаправит на `/admin/login`).

Администратор по умолчанию (`AdminSeeder`):

| Email | Пароль |
|---|---|
| admin@kinotower.ru | admin123 |

## Что сделано по заданиям

1. **Установка Laravel** — Laravel 12, `.env` настроен на MySQL (`DB_HOST=mysql-8.4`).
2. **Миграции** — `genders`, `countries`, `categories` (parent_id, softDeletes), `users` (fio, birthday, gender_id, softDeletes), `films`, `categories_films`, `reviews`, `ratings` — по структуре БД kinotower
   (ключи `int`, `countries.id` — `smallint`, `genders.id` — `tinyint`, даты `datetime`, только `created_at` без `updated_at`).
   Миграция `genders` имеет префикс `0001_01_00`, чтобы выполниться раньше `users` (внешний ключ `gender_id`).
3. **Сиды и фабрики** — `GenderFactory/GenderSeeder`, `CountryFactory/CountrySeeder`, `CategoryFactory/CategorySeeder` (категории с подкатегориями).
4. **Модели и отношения** — `Gender`, `Country`, `Category`, `User`, `Film`, `CategoryFilm` (pivot), `Review`, `Rating`.
   `SoftDeletes` — у `Category`, `User`, `Film`, `Review`. Везде задан `$fillable`.
5. **Шаблон** — AdminLTE 3 (подключён через CDN): `resources/views/admin/layouts/app.blade.php` + partials (navbar, sidebar, footer), страница входа `admin/auth/login.blade.php`, главная `admin/dashboard.blade.php`.
6. **Аутентификация** — таблица и модель `Admin` (Authenticatable), `AdminFactory`, `AdminSeeder`; гард `admin` и провайдер `admins` в `config/auth.php`;
   `App\Providers\RouteServiceProvider` (подключён в `bootstrap/providers.php`) грузит `routes/admin.php` с префиксом `/admin` и группой посредников `admin` (`bootstrap/app.php`);
   `Admin\AuthController` — `index` (форма), `login` (вход), `logout` (выход).

## Маршруты админки

| Метод | URL | Имя | Доступ |
|---|---|---|---|
| GET | /admin/login | admin.login | гость |
| POST | /admin/login | admin.login.submit | гость |
| GET | /admin | admin.home | auth:admin |
| POST | /admin/logout | admin.logout | auth:admin |

## REST API (`/api/v1`)

Аутентификация — Laravel Sanctum, токен передаётся заголовком `Authorization: Bearer <token>`.
Контроллеры: `app/Http/Controllers/Api`, маршруты: `routes/api.php`.

| Метод | URL | Доступ |
|---|---|---|
| GET | /films?page&size&sortBy&sortDir&category&country&search | открытый |
| GET | /films/{id} | открытый |
| GET | /films/{film-id}/reviews | открытый |
| GET | /categories, /countries, /genders | открытый |
| POST | /auth/signup, /auth/signin | открытый |
| POST | /auth/signout | токен |
| GET | /users/{id} | токен |
| PUT, DELETE | /users | токен |
| GET, POST | /users/{user-id}/reviews | токен |
| DELETE | /users/{user-id}/reviews/{id} | токен |
| GET, POST | /users/{user-id}/ratings | токен |
| DELETE | /users/{user-id}/ratings/{id} | токен |

Ошибки валидации — `422` с полем `errors`; без токена — `401`; чужие данные (`{user-id}` не текущий пользователь) — `403`.

### Тесты

```bash
php artisan test
```

Тесты (Pest) лежат в `tests/Feature/Api` и работают на SQLite в памяти (`phpunit.xml`), рабочая база MySQL не затрагивается.

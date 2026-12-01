<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Промежуточная таблица categories_films (связь фильмов и категорий).
 */
class CategoryFilm extends Pivot
{
    protected $table = 'categories_films';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = ['category_id', 'film_id'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }
}

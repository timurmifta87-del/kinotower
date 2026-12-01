<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Корневые категории и их подкатегории
        $tree = [
            'Боевик'      => ['Боевик-триллер', 'Военный боевик'],
            'Комедия'     => ['Романтическая комедия', 'Чёрная комедия'],
            'Драма'       => ['Историческая драма', 'Мелодрама'],
            'Фантастика'  => ['Научная фантастика', 'Фэнтези'],
            'Ужасы'       => [],
            'Мультфильм'  => ['Аниме'],
            'Документальный' => [],
            'Детектив'    => [],
        ];

        foreach ($tree as $parentName => $children) {
            $parent = Category::factory()->create(['name' => $parentName]);

            foreach ($children as $childName) {
                Category::factory()->childOf($parent)->create(['name' => $childName]);
            }
        }
    }
}

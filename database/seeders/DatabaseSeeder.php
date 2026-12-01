<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            GenderSeeder::class,
            CountrySeeder::class,
            CategorySeeder::class,
            AdminSeeder::class,
            FilmSeeder::class,
            UserReviewRatingSeeder::class,
        ]);
    }
}

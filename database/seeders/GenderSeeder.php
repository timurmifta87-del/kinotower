<?php

namespace Database\Seeders;

use App\Models\Gender;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class GenderSeeder extends Seeder
{
    public function run(): void
    {
        Gender::factory()
            ->count(2)
            ->state(new Sequence(
                ['name' => 'Мужской'],
                ['name' => 'Женский'],
            ))
            ->create();
    }
}

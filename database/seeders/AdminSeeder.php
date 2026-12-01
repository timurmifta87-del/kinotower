<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Администратор по умолчанию.
     */
    public function run(): void
    {
        Admin::factory()->create([
            'name' => 'Администратор',
            'email' => 'admin@kinotower.ru',
            'password' => 'admin123', // хешируется кастом 'hashed' в модели
        ]);
    }
}

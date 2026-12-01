<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories_films', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('category_id');
            $table->integer('film_id');

            $table->foreign('category_id')->references('id')->on('categories');
            $table->foreign('film_id')->references('id')->on('films');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories_films');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('films', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('name', 150);
            $table->smallInteger('country_id');
            $table->unsignedSmallInteger('duration');
            $table->year('year_of_issue');
            $table->unsignedTinyInteger('age');
            $table->string('link_img', 255)->nullable();
            $table->string('link_kinopoisk', 255)->nullable();
            $table->string('link_video', 255);
            $table->dateTime('created_at')->nullable();
            $table->softDeletesDatetime();

            $table->foreign('country_id')->references('id')->on('countries');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('films');
    }
};

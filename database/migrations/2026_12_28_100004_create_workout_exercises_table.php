<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_exercises', static function (Blueprint $table) {
            $table->id();

            $table->foreignId('workout_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->unsignedSmallInteger('sets');
            $table->unsignedSmallInteger('reps');
            $table->unsignedSmallInteger('rest_seconds')->nullable();

            $table->timestamps();

            $table->unique(['workout_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::drop('workout_exercises');
    }
};

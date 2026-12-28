<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercise_muscle_group', static function (Blueprint $table) {
            $table->id();

            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('muscle_group_id')->constrained()->cascadeOnDelete();
            $table->string('role');

            $table->timestamps();

            $table->unique(['exercise_id', 'muscle_group_id']);
            $table->index(['muscle_group_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::drop('exercise_muscle_group');
    }
};

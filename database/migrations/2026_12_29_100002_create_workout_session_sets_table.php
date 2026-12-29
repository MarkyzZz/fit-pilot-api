<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_session_sets', static function (Blueprint $table) {
            $table->id();

            $table->foreignId('workout_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->unsignedSmallInteger('set_number');
            $table->unsignedSmallInteger('planned_reps')->nullable();
            $table->unsignedSmallInteger('actual_reps')->nullable();
            $table->decimal('weight', 6, 2)->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->unique(['workout_session_id', 'position', 'set_number']);
        });
    }

    public function down(): void
    {
        Schema::drop('workout_session_sets');
    }
};

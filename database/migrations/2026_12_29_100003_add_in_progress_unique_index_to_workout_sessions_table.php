<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            "CREATE UNIQUE INDEX workout_sessions_user_id_in_progress_unique ON workout_sessions (user_id) WHERE status = 'in_progress'"
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX workout_sessions_user_id_in_progress_unique');
    }
};

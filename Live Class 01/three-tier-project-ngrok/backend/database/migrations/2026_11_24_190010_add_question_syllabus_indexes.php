<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Recovery no-op: indexes/unique already defined in create_questions_table.
 * Kept so environments that partially applied Phase 3 stay consistent.
 */
return new class extends Migration
{
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        //
    }
};

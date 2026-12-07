<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('grade_level_id')
                ->nullable()
                ->after('employee_id')
                ->constrained('grade_levels')
                ->nullOnDelete();
            $table->foreignId('section_id')
                ->nullable()
                ->after('grade_level_id')
                ->constrained('sections')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('section_id');
            $table->dropConstrainedForeignId('grade_level_id');
        });
    }
};

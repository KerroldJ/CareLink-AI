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
            $table->foreignId('tenant_id')
                ->nullable()
                ->after('id')
                ->constrained('tenants')
                ->nullOnDelete();
            $table->string('student_id_number', 64)->nullable()->after('email');
            $table->string('grade_level', 64)->nullable()->after('student_id_number');

            $table->index(['tenant_id', 'student_id_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'student_id_number']);
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn(['student_id_number', 'grade_level']);
        });
    }
};

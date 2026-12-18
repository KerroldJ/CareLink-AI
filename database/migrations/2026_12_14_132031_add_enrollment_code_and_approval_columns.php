<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('enrollment_code', 32)->nullable()->unique()->after('code');
            $table->boolean('allow_student_registration')->default(true)->after('is_active');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_approved')->default(true)->after('section');
            $table->timestamp('approved_at')->nullable()->after('is_approved');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
        });

        // Backfill unique enrollment codes for existing school campuses.
        $existingTenants = DB::table('tenants')->select(['id', 'code'])->get();
        foreach ($existingTenants as $tenant) {
            $prefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) $tenant->code) ?: 'CAMPUS');
            $prefix = substr($prefix, 0, 8);

            do {
                $candidate = $prefix.'-'.strtoupper(Str::random(6));
            } while (DB::table('tenants')->where('enrollment_code', $candidate)->exists());

            DB::table('tenants')
                ->where('id', $tenant->id)
                ->update(['enrollment_code' => $candidate]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['is_approved', 'approved_at']);
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropUnique(['enrollment_code']);
            $table->dropColumn(['enrollment_code', 'allow_student_registration']);
        });
    }
};

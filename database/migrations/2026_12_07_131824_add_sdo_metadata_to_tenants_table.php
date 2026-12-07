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
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('school_id_code', 32)->nullable()->unique()->after('code');
            $table->string('municipality', 100)->nullable()->index()->after('address');
            $table->string('district', 100)->nullable()->after('municipality');
            $table->string('school_level', 32)->default('integrated')->index()->after('district');
            $table->decimal('latitude', 10, 7)->nullable()->after('school_level');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropUnique(['school_id_code']);
            $table->dropIndex(['municipality']);
            $table->dropIndex(['school_level']);
            $table->dropColumn([
                'school_id_code',
                'municipality',
                'district',
                'school_level',
                'latitude',
                'longitude',
            ]);
        });
    }
};

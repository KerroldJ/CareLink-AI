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
        Schema::create('learner_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('lrn', 20)->nullable()->unique();
            $table->date('birthdate')->nullable();
            $table->string('sex', 20)->nullable();
            $table->string('guardian_name', 120)->nullable();
            $table->string('guardian_relationship', 64)->nullable();
            $table->string('guardian_phone', 50)->nullable();
            $table->string('home_address')->nullable();
            $table->text('emergency_contact_notes')->nullable();
            $table->timestamp('parental_consent_signed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learner_profiles');
    }
};

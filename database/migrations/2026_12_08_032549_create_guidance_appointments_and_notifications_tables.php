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
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::create('guidance_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('counselor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('screening_submission_id')->nullable()->constrained('screening_submissions')->nullOnDelete();
            $table->foreignId('parent_appointment_id')->nullable()->constrained('guidance_appointments')->nullOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('status', 24)->default('scheduled')->index();
            $table->string('appointment_type', 24)->default('initial');
            $table->string('mode', 24)->default('in_person');
            $table->string('location', 160)->default('School Guidance Office');
            $table->string('slot_rationale')->nullable();
            $table->string('excuse_pass_code', 40)->unique();
            $table->timestamp('adviser_notified_at')->nullable();
            $table->timestamp('reminder_24h_sent_at')->nullable();
            $table->timestamp('reminder_1h_sent_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'counselor_id', 'starts_at']);
            $table->index(['tenant_id', 'learner_id', 'starts_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guidance_appointments');
        Schema::dropIfExists('notifications');
    }
};

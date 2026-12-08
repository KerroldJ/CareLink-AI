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
        Schema::create('guidance_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('case_code', 40)->unique();
            $table->foreignId('learner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('counselor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('screening_submission_id')->nullable()->constrained('screening_submissions')->nullOnDelete();
            $table->string('source', 32);
            $table->string('priority_level', 24)->index();
            $table->string('status', 40)->index();
            $table->string('primary_concern_domain', 32)->nullable()->index();
            $table->string('resolution_category', 80)->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'priority_level']);
            $table->index(['tenant_id', 'learner_id']);
        });

        Schema::table('guidance_appointments', function (Blueprint $table) {
            $table->foreignId('guidance_case_id')
                ->nullable()
                ->after('counselor_id')
                ->constrained('guidance_cases')
                ->nullOnDelete();
        });

        Schema::create('case_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guidance_case_id')->constrained('guidance_cases')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['guidance_case_id', 'created_at']);
        });

        Schema::create('consultation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('guidance_case_id')->constrained('guidance_cases')->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('guidance_appointments')->nullOnDelete();
            $table->foreignId('counselor_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('conducted_at');
            $table->unsignedSmallInteger('duration_minutes')->default(45);
            $table->string('modality', 24)->default('in_person');
            $table->text('session_notes');
            $table->text('assessment_summary')->nullable();
            $table->text('risk_observations')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'guidance_case_id', 'conducted_at']);
        });

        Schema::create('intervention_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('guidance_case_id')->constrained('guidance_cases')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('goal');
            $table->text('strategy');
            $table->date('target_date')->nullable();
            $table->string('status', 24)->default('planned')->index();
            $table->text('outcome_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'guidance_case_id', 'status']);
        });

        Schema::create('guidance_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('guidance_case_id')->nullable()->constrained('guidance_cases')->nullOnDelete();
            $table->foreignId('learner_id')->constrained('users')->cascadeOnDelete();
            $table->string('direction', 20)->index();
            $table->foreignId('referred_by_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_counselor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('external_agency', 160)->nullable();
            $table->text('observable_reason');
            $table->string('urgency', 24)->index();
            $table->string('status', 24)->default('pending')->index();
            $table->string('outcome_summary')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'direction', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guidance_referrals');
        Schema::dropIfExists('intervention_plans');
        Schema::dropIfExists('consultation_sessions');
        Schema::dropIfExists('case_status_logs');

        Schema::table('guidance_appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guidance_case_id');
        });

        Schema::dropIfExists('guidance_cases');
    }
};

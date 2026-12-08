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
        Schema::create('screening_instruments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title', 160);
            $table->string('school_level', 32)->index();
            $table->unsignedSmallInteger('version')->default(1);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('screening_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screening_instrument_id')->constrained('screening_instruments')->cascadeOnDelete();
            $table->string('domain', 32)->index();
            $table->text('prompt');
            $table->json('response_options');
            $table->unsignedTinyInteger('weight')->default(1);
            $table->boolean('is_reverse_scored')->default(false);
            $table->boolean('is_crisis_indicator')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['screening_instrument_id', 'sort_order']);
        });

        Schema::create('screening_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('screening_instrument_id')->constrained('screening_instruments')->cascadeOnDelete();
            $table->string('school_level', 32)->index();
            $table->text('learner_reflection')->nullable();
            $table->json('domain_scores');
            $table->unsignedTinyInteger('normalized_score');
            $table->string('priority_level', 24)->index();
            $table->unsignedTinyInteger('priority_weight')->index();
            $table->text('ai_triage_summary');
            $table->json('ai_priority_factors');
            $table->string('recommended_response_window', 120);
            $table->string('triage_engine_version', 40)->default('carelink-hybrid-v1');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->index(['tenant_id', 'priority_weight', 'submitted_at']);
            $table->index(['tenant_id', 'learner_id', 'submitted_at']);
        });

        Schema::create('screening_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screening_submission_id')->constrained('screening_submissions')->cascadeOnDelete();
            $table->foreignId('screening_question_id')->constrained('screening_questions')->cascadeOnDelete();
            $table->unsignedTinyInteger('response_value');
            $table->string('response_label', 80);
            $table->unsignedTinyInteger('risk_score');
            $table->timestamps();

            $table->unique(['screening_submission_id', 'screening_question_id']);
        });

        Schema::create('severe_case_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('screening_submission_id')->nullable()->constrained('screening_submissions')->nullOnDelete();
            $table->string('alert_code', 40)->unique();
            $table->string('priority_level', 24)->index();
            $table->string('grade_band', 32)->index();
            $table->json('concern_domains');
            $table->string('summary_message');
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'acknowledged_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('severe_case_alerts');
        Schema::dropIfExists('screening_answers');
        Schema::dropIfExists('screening_submissions');
        Schema::dropIfExists('screening_questions');
        Schema::dropIfExists('screening_instruments');
    }
};

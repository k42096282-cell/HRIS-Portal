<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('company_id')->constrained('companies');
            $table->enum('document_type', ['salary_certificate', 'service_letter', 'experience_letter', 'embassy_letter']);
            $table->string('purpose');
            $table->string('verification_token', 64)->unique();
            $table->enum('status', ['pending', 'approved', 'rejected', 'issued']);
            $table->string('qr_code_url')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->string('rejection_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('position_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained('positions');
            $table->foreignId('skill_id')->constrained('skills');
            $table->integer('required_level');
            $table->timestamps();
            $table->unique(['position_id', 'skill_id']);
        });

        Schema::create('user_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('skill_id')->constrained('skills');
            $table->integer('current_level');
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'skill_id']);
        });

        Schema::create('training_courses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('provider');
            $table->integer('duration_hours');
            $table->string('category');
            $table->text('description')->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('user_course_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('course_id')->constrained('training_courses');
            $table->enum('status', ['enrolled', 'in_progress', 'completed', 'dropped']);
            $table->integer('progress_percentage')->default(0);
            $table->decimal('score', 5, 2)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets');
            $table->foreignId('user_id')->constrained('users');
            $table->text('message');
            $table->boolean('is_internal_note')->default(false);
            $table->timestamps();
        });

        Schema::create('ehs_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies');
            $table->foreignId('reported_by_user_id')->constrained('users');
            $table->enum('incident_type', ['near_miss', 'injury', 'property_damage', 'environmental_hazard']);
            $table->enum('severity', ['low', 'medium', 'high', 'critical']);
            $table->date('incident_date');
            $table->string('location');
            $table->text('description');
            $table->text('root_cause')->nullable();
            $table->text('preventive_actions')->nullable();
            $table->string('iso_standard_ref')->default('ISO 45001:2018');
            $table->enum('status', ['reported', 'investigating', 'action_taken', 'closed']);
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('insurance_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies');
            $table->string('provider_name');
            $table->string('policy_number');
            $table->string('tier_name');
            $table->string('network_category');
            $table->decimal('max_coverage_limit', 12, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();
        });

        Schema::create('user_insurance_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('policy_id')->constrained('insurance_policies');
            $table->string('membership_number')->unique();
            $table->string('dependent_name')->nullable();
            $table->enum('relation', ['self', 'spouse', 'child']);
            $table->string('blood_group')->nullable();
            $table->enum('status', ['active', 'suspended', 'cancelled']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_insurance_cards');
        Schema::dropIfExists('insurance_policies');
        Schema::dropIfExists('ehs_incidents');
        Schema::dropIfExists('ticket_replies');
        Schema::dropIfExists('user_course_enrollments');
        Schema::dropIfExists('training_courses');
        Schema::dropIfExists('user_skills');
        Schema::dropIfExists('position_skills');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('document_requests');
    }
};

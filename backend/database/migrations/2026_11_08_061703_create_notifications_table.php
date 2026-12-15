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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // Target recipient
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete(); // Sender / Applicant
            $table->string('type'); // leave_request, advance_request, memo_acknowledgment, performance_review, general
            $table->string('title');
            $table->text('message');
            $table->string('action_url')->nullable();
            
            // Approval Card Attributes
            $table->boolean('requires_action')->default(false);
            $table->string('action_type')->nullable(); // approve_reject, acknowledge, view
            $table->string('target_type')->nullable(); // Leave, FinancialAdvance, EmployeeMemo, etc.
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('action_status')->default('pending'); // pending, approved, rejected, completed
            $table->json('metadata')->nullable(); // Any payload details (e.g., amount, duration, leave_type)

            $table->timestamp('read_at')->nullable();
            $table->timestamp('actioned_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
            $table->index(['user_id', 'requires_action', 'action_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};

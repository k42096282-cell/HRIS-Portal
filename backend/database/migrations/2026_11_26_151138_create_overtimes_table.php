<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overtimes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('company_id')->nullable()->constrained('companies')->onDelete('cascade');
            $table->foreignId('submitted_by')->constrained('users')->onDelete('cascade');
            $table->date('overtime_date');
            $table->decimal('hours', 5, 2); // Minimum 2.00 hours
            $table->text('reason');
            
            // Workflow status:
            // pending_manager: submitted by employee, waiting for line manager
            // pending_higher_manager: submitted by line manager, waiting for manager's manager
            // pending_hr: manager approved, waiting for HR
            // approved: HR approved and settlement applied
            // rejected: rejected at any stage
            $table->string('status', 30)->default('pending_manager');
            
            // Approvals tracking
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('manager_approved_at')->nullable();
            
            $table->foreignId('higher_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('higher_manager_approved_at')->nullable();
            
            $table->foreignId('hr_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hr_approved_at')->nullable();
            
            // HR Decision: 'cash' or 'leave_hours'
            $table->enum('compensation_type', ['cash', 'leave_hours'])->nullable();
            $table->decimal('cash_amount', 12, 2)->nullable();
            $table->decimal('leave_days_added', 5, 2)->nullable();
            
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['user_id', 'status']);
            $table->index(['overtime_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtimes');
    }
};

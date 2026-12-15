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
        // 1. Audit Logs (Immutable security and compliance history)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type'); // e.g., 'SECURITY_VIOLATION', 'AUTH_LOGIN', 'PROFILE_UPDATE', 'LEAVE_STATUS_CHANGED'
            $table->string('auditable_type')->nullable(); // Polymorphic model
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('details')->nullable();
            $table->timestamps();

            $table->index(['event_type', 'user_id']);
            $table->index(['auditable_type', 'auditable_id']);
        });

        // 2. Leave Balances (Annual, Sick, Emergency, etc.)
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->year('year');
            $table->string('leave_type'); // annual, sick, unpaid, emergency, maternity, paternity
            $table->decimal('allocated_days', 5, 2)->default(0.00);
            $table->decimal('used_days', 5, 2)->default(0.00);
            $table->decimal('pending_days', 5, 2)->default(0.00);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'year', 'leave_type']);
        });

        // 3. Leaves (Requests & Approvals)
        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('leave_type');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('days_count', 5, 2);
            $table->text('reason')->nullable();
            $table->string('attachment_path')->nullable();
            $table->enum('status', ['pending', 'line_manager_approved', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status', 'start_date']);
            $table->index(['company_id', 'status']);
        });

        // 4. Financial Advances (Salary advances & loans)
        Schema::create('financial_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->decimal('requested_amount', 12, 2);
            $table->decimal('approved_amount', 12, 2)->nullable();
            $table->integer('installments_count')->default(1);
            $table->decimal('monthly_installment', 12, 2)->default(0.00);
            $table->date('start_deduction_month');
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected', 'active', 'repaid'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
        });

        // 5. Payrolls
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('payroll_month'); // e.g. 2026-10
            $table->decimal('basic_salary', 12, 2);
            $table->decimal('allowances', 12, 2)->default(0.00);
            $table->decimal('overtime', 12, 2)->default(0.00);
            $table->decimal('deductions', 12, 2)->default(0.00);
            $table->decimal('financial_advance_deduction', 12, 2)->default(0.00);
            $table->decimal('net_salary', 12, 2);
            $table->string('payslip_pdf_path')->nullable();
            $table->enum('status', ['draft', 'processed', 'paid'])->default('draft');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'payroll_month']);
            $table->index(['company_id', 'payroll_month', 'status']);
        });

        // 6. Attendance (Biometric & Manual logs)
        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->time('clock_in')->nullable();
            $table->time('clock_out')->nullable();
            $table->decimal('work_hours', 5, 2)->default(0.00);
            $table->decimal('overtime_hours', 5, 2)->default(0.00);
            $table->enum('status', ['present', 'absent', 'late', 'half_day', 'holiday', 'on_leave'])->default('present');
            $table->string('biometric_device_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'date']);
            $table->index(['date', 'status']);
        });

        // 7. Resignations & Clearance
        Schema::create('resignations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->date('notice_date');
            $table->date('requested_last_working_day');
            $table->date('approved_last_working_day')->nullable();
            $table->text('reason');
            $table->json('clearance_checklist_json')->nullable(); // IT, Finance, HR, Operations clearances
            $table->decimal('eosg_amount', 12, 2)->nullable(); // End of service gratuity
            $table->enum('status', ['submitted', 'in_clearance', 'approved', 'rejected', 'completed'])->default('submitted');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
        });

        // 8. Performance Reviews
        Schema::create('performance_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->enum('review_type', ['probation_90_days', 'annual', 'mid_year', 'pip'])->default('annual');
            $table->string('review_period'); // e.g., '2026-Annual', 'Q1-2026'
            $table->decimal('score', 5, 2)->nullable();
            $table->json('kpi_evaluations_json')->nullable();
            $table->text('strengths')->nullable();
            $table->text('areas_for_improvement')->nullable();
            $table->text('employee_feedback')->nullable();
            $table->enum('status', ['draft', 'submitted_by_manager', 'employee_acknowledged', 'finalized'])->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'review_type', 'status']);
        });

        // 9. Announcements & Policies
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete(); // null = all holding companies
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->longText('content');
            $table->enum('priority', ['normal', 'important', 'critical'])->default('normal');
            $table->boolean('requires_acknowledgement')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'published_at', 'priority']);
        });

        // 10. Assets & Equipment Custody
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('asset_code')->unique();
            $table->string('name');
            $table->string('category'); // Laptop, Phone, Vehicle, Logistics Tool
            $table->string('serial_number')->nullable();
            $table->date('purchase_date')->nullable();
            $table->decimal('value', 12, 2)->default(0.00);
            $table->enum('status', ['available', 'assigned', 'in_maintenance', 'disposed'])->default('available');
            $table->timestamp('assigned_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status', 'category']);
        });

        // 11. Travel Trips & Per-Diem
        Schema::create('travel_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('destination');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('business_purpose');
            $table->decimal('estimated_cost', 12, 2)->default(0.00);
            $table->decimal('actual_cost', 12, 2)->default(0.00);
            $table->decimal('per_diem_daily_rate', 10, 2)->default(0.00);
            $table->json('receipts_json')->nullable();
            $table->enum('status', ['submitted', 'manager_approved', 'finance_approved', 'completed', 'rejected'])->default('submitted');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
        });

        // 12. Tickets & Helpdesk
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('ticket_number')->unique();
            $table->string('subject');
            $table->string('category'); // Payroll, Grievance, Logistics, General HR
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->text('description');
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status', 'priority']);
        });

        // 13. Kudos & Recognition Wall
        Schema::create('kudos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('core_value'); // e.g. "Excellence", "Integrity", "Safety", "Teamwork"
            $table->text('message');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['receiver_id', 'company_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kudos');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('travel_trips');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('performance_reviews');
        Schema::dropIfExists('resignations');
        Schema::dropIfExists('attendance');
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('financial_advances');
        Schema::dropIfExists('leaves');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('audit_logs');
    }
};

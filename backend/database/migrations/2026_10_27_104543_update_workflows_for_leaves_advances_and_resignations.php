<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Leaves updates
        Schema::table('leaves', function (Blueprint $table) {
            if (!Schema::hasColumn('leaves', 'supervisor_id')) {
                $table->foreignId('supervisor_id')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('leaves', 'supervisor_approved_at')) {
                $table->timestamp('supervisor_approved_at')->nullable()->after('supervisor_id');
            }
            if (!Schema::hasColumn('leaves', 'approval_tier')) {
                // 'supervisor' (for annual/uncertified sick) or 'hr' (for special leaves with attachments)
                $table->string('approval_tier')->default('supervisor')->after('supervisor_approved_at');
            }
        });

        // 2. Financial Advances updates (Manager approval, Department manager approval, HR approval, Payment voucher)
        Schema::table('financial_advances', function (Blueprint $table) {
            if (!Schema::hasColumn('financial_advances', 'dept_manager_approved_by')) {
                $table->foreignId('dept_manager_approved_by')->nullable()->after('manager_approved_by')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('financial_advances', 'dept_manager_approved_at')) {
                $table->timestamp('dept_manager_approved_at')->nullable()->after('dept_manager_approved_by');
            }
            if (!Schema::hasColumn('financial_advances', 'hr_approved_by')) {
                $table->foreignId('hr_approved_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('financial_advances', 'hr_approved_at')) {
                $table->timestamp('hr_approved_at')->nullable()->after('hr_approved_by');
            }
            if (!Schema::hasColumn('financial_advances', 'payment_voucher_no')) {
                $table->string('payment_voucher_no')->nullable()->after('status');
            }
            if (!Schema::hasColumn('financial_advances', 'payment_voucher_issued_at')) {
                $table->timestamp('payment_voucher_issued_at')->nullable()->after('payment_voucher_no');
            }
            if (!Schema::hasColumn('financial_advances', 'treasury_notified_at')) {
                $table->timestamp('treasury_notified_at')->nullable()->after('payment_voucher_issued_at');
            }
        });

        // 3. Resignations Asset return and clearance tracking
        Schema::table('resignations', function (Blueprint $table) {
            if (!Schema::hasColumn('resignations', 'assets_returned_json')) {
                $table->json('assets_returned_json')->nullable()->after('clearance_checklist_json');
            }
            if (!Schema::hasColumn('resignations', 'assets_confirmed_at')) {
                $table->timestamp('assets_confirmed_at')->nullable()->after('assets_returned_json');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->dropForeign(['supervisor_id']);
            $table->dropColumn(['supervisor_id', 'supervisor_approved_at', 'approval_tier']);
        });

        Schema::table('financial_advances', function (Blueprint $table) {
            $table->dropForeign(['dept_manager_approved_by']);
            $table->dropForeign(['hr_approved_by']);
            $table->dropColumn([
                'dept_manager_approved_by',
                'dept_manager_approved_at',
                'hr_approved_by',
                'hr_approved_at',
                'payment_voucher_no',
                'payment_voucher_issued_at',
                'treasury_notified_at'
            ]);
        });

        Schema::table('resignations', function (Blueprint $table) {
            $table->dropColumn(['assets_returned_json', 'assets_confirmed_at']);
        });
    }
};

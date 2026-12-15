<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Financial Custodies (العهد المالية المستديمة والمؤقتة)
        if (!Schema::hasTable('financial_custodies')) {
            Schema::create('financial_custodies', function (Blueprint $table) {
                $table->id();
                $table->string('custody_number')->unique(); // e.g. CUST-2026-001
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->enum('type', ['permanent', 'temporary'])->default('permanent'); // عهدة مستديمة أو مؤقتة
                $table->decimal('total_amount', 14, 2); // سقف العهدة الحالي
                $table->decimal('current_balance', 14, 2); // الرصيد المتبقي
                $table->enum('currency', ['SYP', 'USD'])->default('SYP');
                $table->text('purpose');
                $table->enum('status', [
                    'active',              // نشطة ومصروفة
                    'pending_manager',     // بانتظار موافقة المسؤول المباشر
                    'pending_finance_mgr', // بانتظار موافقة المدير المالي
                    'pending_disbursement',// بانتظار إعداد وتجهيز الصرف من القسم المالي
                    'pending_settlement',  // بانتظار تسوية المصاريف
                    'closed',              // مغلقة ومسواة بالكامل
                    'rejected'             // مرفوضة
                ])->default('pending_manager');

                // Approval Workflow Actors
                $table->foreignId('direct_manager_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('direct_manager_approved_at')->nullable();
                $table->foreignId('finance_manager_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('finance_manager_approved_at')->nullable();
                $table->foreignId('disbursed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('disbursed_at')->nullable();
                $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('closed_at')->nullable();

                $table->text('rejection_reason')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['user_id', 'status']);
                $table->index(['company_id', 'status']);
            });
        }

        // 2. Financial Custody Operations (طلبات تعديل سقف، تسوية فواتير، إعادة تمويل، إغلاق)
        if (!Schema::hasTable('custody_operations')) {
            Schema::create('custody_operations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('custody_id')->constrained('financial_custodies')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('operation_number')->unique(); // e.g. COP-2026-0001
                $table->enum('operation_type', [
                    'initial_issue',   // طلب إصدار عهدة جديدة
                    'increase_limit',  // طلب رفع سقف العهدة
                    'decrease_limit',  // طلب تخفيض سقف العهدة
                    'settlement',      // تقديم تسوية مصاريف وفواتير
                    'refill',          // تقديم إعادة تمويل عهدة
                    'closure'          // طلب إغلاق وتصفية العهدة
                ]);
                $table->decimal('amount', 14, 2);
                $table->decimal('new_limit', 14, 2)->nullable(); // في حال رفع أو تخفيض السقف
                $table->text('description');
                $table->json('invoices_json')->nullable(); // فواتير ومرفقات التسوية
                $table->enum('status', [
                    'pending_manager',
                    'pending_finance_mgr',
                    'pending_preparation', // لدى القسم المالي للإعداد
                    'completed',
                    'rejected'
                ])->default('pending_manager');

                $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('manager_approved_at')->nullable();
                $table->foreignId('finance_manager_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('finance_manager_approved_at')->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();

                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 3. Service Vehicle Requests (طلب سيارة خدمة)
        if (!Schema::hasTable('service_vehicle_requests')) {
            Schema::create('service_vehicle_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_number')->unique(); // e.g. SVR-2026-001
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->string('destination');
                $table->dateTime('departure_time');
                $table->dateTime('estimated_return_time');
                $table->text('business_purpose');
                $table->integer('passengers_count')->default(1);
                $table->string('vehicle_assigned')->nullable();
                $table->string('driver_assigned')->nullable();
                $table->enum('status', [
                    'pending_review', // بانتظار مراجعة مسؤول الخدمات/السيارات
                    'approved',       // تمت الموافقة وتعيين السيارة
                    'dispatched',     // تم الانطلاق
                    'completed',      // تم الانتهاء والعودة
                    'rejected'        // مرفوض
                ])->default('pending_review');

                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('assigned_at')->nullable();
                $table->text('admin_notes')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['user_id', 'status']);
            });
        }

        // 4. Password Reset Requests by Admin Notice (طلب استعادة كلمة المرور عبر إشعار السوبر أدمن)
        if (!Schema::hasTable('password_reset_admin_requests')) {
            Schema::create('password_reset_admin_requests', function (Blueprint $table) {
                $table->id();
                $table->string('identifier'); // email, employee_id or username
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('requester_ip')->nullable();
                $table->enum('status', ['pending', 'processed', 'dismissed'])->default('pending');
                $table->string('temp_password_generated')->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_admin_requests');
        Schema::dropIfExists('service_vehicle_requests');
        Schema::dropIfExists('custody_operations');
        Schema::dropIfExists('financial_custodies');
    }
};

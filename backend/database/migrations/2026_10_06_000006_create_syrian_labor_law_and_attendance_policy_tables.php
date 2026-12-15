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
        // 1. Enhanced attendance fields for Syrian Labor Law No. 17 & The Bridge Co. 2026 Attendance Policy
        Schema::table('attendance', function (Blueprint $table) {
            if (!Schema::hasColumn('attendance', 'delay_minutes')) {
                $table->integer('delay_minutes')->default(0)->after('clock_out');
            }
            if (!Schema::hasColumn('attendance', 'grace_minutes_used')) {
                $table->integer('grace_minutes_used')->default(0)->after('delay_minutes');
            }
            if (!Schema::hasColumn('attendance', 'delay_deduction_hours')) {
                $table->decimal('delay_deduction_hours', 5, 2)->default(0.00)->after('grace_minutes_used');
            }
            if (!Schema::hasColumn('attendance', 'delay_deduction_amount')) {
                $table->decimal('delay_deduction_amount', 12, 2)->default(0.00)->after('delay_deduction_hours');
            }
            if (!Schema::hasColumn('attendance', 'is_bus_delayed')) {
                $table->boolean('is_bus_delayed')->default(false)->after('delay_deduction_amount');
            }
            if (!Schema::hasColumn('attendance', 'is_forgotten_punch')) {
                $table->boolean('is_forgotten_punch')->default(false)->after('is_bus_delayed');
            }
            if (!Schema::hasColumn('attendance', 'is_holiday_work')) {
                $table->boolean('is_holiday_work')->default(false)->after('is_forgotten_punch');
            }
            if (!Schema::hasColumn('attendance', 'overtime_rate_multiplier')) {
                $table->decimal('overtime_rate_multiplier', 4, 2)->default(1.00)->after('is_holiday_work');
            }
        });

        // 2. Bus Delay Incident Tracking Table
        if (!Schema::hasTable('bus_delay_reports')) {
            Schema::create('bus_delay_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('reported_by')->constrained('users')->cascadeOnDelete();
                $table->date('date');
                $table->string('route_name');
                $table->integer('delay_minutes');
                $table->text('reason');
                $table->json('affected_user_ids')->nullable();
                $table->enum('status', ['submitted', 'approved', 'rejected'])->default('approved');
                $table->timestamps();

                $table->index(['date', 'route_name']);
            });
        }

        // 3. User Flags for Remote/Hazardous and Bus assignments
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_hazardous_remote_duty')) {
                $table->boolean('is_hazardous_remote_duty')->default(false)->after('status');
            }
            if (!Schema::hasColumn('users', 'bus_route')) {
                $table->string('bus_route')->nullable()->after('is_hazardous_remote_duty');
            }
            if (!Schema::hasColumn('users', 'is_managerial_shift')) {
                $table->boolean('is_managerial_shift')->default(false)->after('bus_route');
            }
            if (!Schema::hasColumn('users', 'birth_date')) {
                $table->date('birth_date')->nullable()->after('is_managerial_shift');
            }
        });

        // 4. Fractional and Special Leave properties on leaves table
        Schema::table('leaves', function (Blueprint $table) {
            if (!Schema::hasColumn('leaves', 'fraction_type')) {
                $table->enum('fraction_type', ['full_day', 'half_day_start', 'half_day_end', 'quarter_day'])->default('full_day')->after('days_count');
            }
            if (!Schema::hasColumn('leaves', 'certified_medical')) {
                $table->boolean('certified_medical')->default(false)->after('fraction_type');
            }
            if (!Schema::hasColumn('leaves', 'child_birth_order')) {
                $table->integer('child_birth_order')->nullable()->after('certified_medical');
            }
            if (!Schema::hasColumn('leaves', 'kinship_degree')) {
                $table->integer('kinship_degree')->nullable()->after('child_birth_order');
            }
        });

        // 5. Payroll table enhancement for breakdown items
        Schema::table('payrolls', function (Blueprint $table) {
            if (!Schema::hasColumn('payrolls', 'delay_deductions')) {
                $table->decimal('delay_deductions', 12, 2)->default(0.00)->after('deductions');
            }
            if (!Schema::hasColumn('payrolls', 'holiday_overtime_pay')) {
                $table->decimal('holiday_overtime_pay', 12, 2)->default(0.00)->after('overtime');
            }
            if (!Schema::hasColumn('payrolls', 'sick_leave_discount')) {
                $table->decimal('sick_leave_discount', 12, 2)->default(0.00)->after('delay_deductions');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance', function (Blueprint $table) {
            $table->dropColumn([
                'delay_minutes',
                'grace_minutes_used',
                'delay_deduction_hours',
                'delay_deduction_amount',
                'is_bus_delayed',
                'is_forgotten_punch',
                'is_holiday_work',
                'overtime_rate_multiplier',
            ]);
        });

        Schema::dropIfExists('bus_delay_reports');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'is_hazardous_remote_duty',
                'bus_route',
                'is_managerial_shift',
                'birth_date',
            ]);
        });

        Schema::table('leaves', function (Blueprint $table) {
            $table->dropColumn([
                'fraction_type',
                'certified_medical',
                'child_birth_order',
                'kinship_degree',
            ]);
        });

        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropColumn([
                'delay_deductions',
                'holiday_overtime_pay',
                'sick_leave_discount',
            ]);
        });
    }
};

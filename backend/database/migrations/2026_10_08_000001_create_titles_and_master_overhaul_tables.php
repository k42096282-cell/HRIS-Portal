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
        // 1. Add direct_manager_id and biometric_user_id to users
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'direct_manager_id')) {
                $table->foreignId('direct_manager_id')->nullable()->after('position_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'biometric_user_id')) {
                $table->string('biometric_user_id')->nullable()->unique()->after('employee_id');
            }
        });

        // 2. Job Titles Registry (List of Titles Taxonomy)
        Schema::create('job_titles_registry', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('job_title_ar');
            $table->string('job_title_en');
            $table->string('division')->nullable();
            $table->string('department')->nullable();
            $table->string('section')->nullable();
            $table->string('unit')->nullable();
            $table->string('job_level')->nullable(); // e.g. Executive, Senior Manager, Specialist, Officer
            $table->unsignedBigInteger('default_direct_manager_title_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'job_title_en']);
        });

        // 3. Announcements Category Column
        Schema::table('announcements', function (Blueprint $table) {
            if (!Schema::hasColumn('announcements', 'category')) {
                $table->string('category')->default('policy')->after('priority'); // policy, circular, newsletter
            }
        });

        // 4. Financial Advances manager approval tracking
        Schema::table('financial_advances', function (Blueprint $table) {
            if (!Schema::hasColumn('financial_advances', 'manager_approved_by')) {
                $table->foreignId('manager_approved_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
                $table->timestamp('manager_approved_at')->nullable()->after('manager_approved_by');
            }
        });

        // 5. Payroll verification token for QR code
        Schema::table('payrolls', function (Blueprint $table) {
            if (!Schema::hasColumn('payrolls', 'verification_token')) {
                $table->string('verification_token', 64)->nullable()->unique()->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            if (Schema::hasColumn('payrolls', 'verification_token')) {
                $table->dropColumn('verification_token');
            }
        });

        Schema::table('financial_advances', function (Blueprint $table) {
            if (Schema::hasColumn('financial_advances', 'manager_approved_by')) {
                $table->dropForeign(['manager_approved_by']);
                $table->dropColumn(['manager_approved_by', 'manager_approved_at']);
            }
        });

        Schema::table('announcements', function (Blueprint $table) {
            if (Schema::hasColumn('announcements', 'category')) {
                $table->dropColumn('category');
            }
        });

        Schema::dropIfExists('job_titles_registry');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'direct_manager_id')) {
                $table->dropForeign(['direct_manager_id']);
                $table->dropColumn('direct_manager_id');
            }
            if (Schema::hasColumn('users', 'biometric_user_id')) {
                $table->dropColumn('biometric_user_id');
            }
        });
    }
};

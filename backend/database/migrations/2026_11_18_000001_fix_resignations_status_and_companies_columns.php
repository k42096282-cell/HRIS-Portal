<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Fix: Add 'pending' to resignations.status enum
     * Fix: Add missing columns to companies table
     */
    public function up(): void
    {
        // --- Fix 1: Resignations status enum - add 'pending' ---
        DB::statement("ALTER TABLE `resignations` MODIFY `status` ENUM(
            'pending',
            'submitted',
            'in_clearance',
            'approved',
            'rejected',
            'completed'
        ) NOT NULL DEFAULT 'pending'");

        // --- Fix 2: Companies table - add missing columns ---
        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'name_ar')) {
                $table->string('name_ar', 255)->nullable()->after('name');
            }
            if (!Schema::hasColumn('companies', 'short_code')) {
                $table->string('short_code', 20)->nullable()->unique()->after('name_ar');
            }
            if (!Schema::hasColumn('companies', 'address')) {
                $table->string('address', 500)->nullable()->after('short_code');
            }
            if (!Schema::hasColumn('companies', 'phone')) {
                $table->string('phone', 50)->nullable()->after('address');
            }
            if (!Schema::hasColumn('companies', 'email')) {
                $table->string('email', 255)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('companies', 'cr_number')) {
                $table->string('cr_number', 100)->nullable()->after('email');
            }
            if (!Schema::hasColumn('companies', 'industry')) {
                $table->string('industry', 150)->nullable()->after('cr_number');
            }
            if (!Schema::hasColumn('companies', 'logo_url')) {
                $table->string('logo_url', 500)->nullable()->after('industry');
            }
        });
    }

    public function down(): void
    {
        // Revert resignations status enum
        DB::statement("ALTER TABLE `resignations` MODIFY `status` ENUM(
            'submitted',
            'in_clearance',
            'approved',
            'rejected',
            'completed'
        ) NOT NULL DEFAULT 'submitted'");

        // Remove added columns from companies
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumnIfExists(['name_ar', 'short_code', 'address', 'phone', 'email', 'cr_number', 'industry', 'logo_url']);
        });
    }
};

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
        // 1. Add currency and individual_permissions_json to users table
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'currency')) {
                $table->enum('currency', ['USD', 'SYP'])->default('USD')->after('basic_salary');
            }
            if (!Schema::hasColumn('users', 'individual_permissions_json')) {
                $table->json('individual_permissions_json')->nullable()->after('role_id');
            }
        });

        // 2. Add currency to payrolls table
        Schema::table('payrolls', function (Blueprint $table) {
            if (!Schema::hasColumn('payrolls', 'currency')) {
                $table->enum('currency', ['USD', 'SYP'])->default('USD')->after('net_salary');
            }
        });

        // 3. Add currency to financial_advances table
        Schema::table('financial_advances', function (Blueprint $table) {
            if (!Schema::hasColumn('financial_advances', 'currency')) {
                $table->enum('currency', ['USD', 'SYP'])->default('USD')->after('monthly_installment');
            }
        });

        // 4. Add currency to travel_trips table
        Schema::table('travel_trips', function (Blueprint $table) {
            if (!Schema::hasColumn('travel_trips', 'currency')) {
                $table->enum('currency', ['USD', 'SYP'])->default('USD');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['currency', 'individual_permissions_json']);
        });

        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropColumn('currency');
        });

        Schema::table('financial_advances', function (Blueprint $table) {
            $table->dropColumn('currency');
        });

        Schema::table('travel_trips', function (Blueprint $table) {
            $table->dropColumn('currency');
        });
    }
};

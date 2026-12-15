<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Settings for Kudos (budget, point values, allowed roles, awards)
        if (!Schema::hasTable('kudos_settings')) {
            Schema::create('kudos_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->json('value');
                $table->timestamps();
            });

            // Seed default settings
            DB::table('kudos_settings')->insert([
                [
                    'key' => 'general_config',
                    'value' => json_encode([
                        'monthly_engagement_budget' => 50, // 50 interaction points per employee/month
                        'points_per_like' => 4,
                        'engagement_to_wallet_conversion_ratio' => 1.0, // at month-end, used engagement pts convert to wallet pts
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'key' => 'post_categories',
                    'value' => json_encode([
                        'thank_you' => ['name_ar' => 'بطاقة شكر وعرفان', 'name_en' => 'Thank You Card', 'points' => 8, 'allowed_roles' => ['all']],
                        'good_job' => ['name_ar' => 'عمل متقن ومميز', 'name_en' => 'Good Job', 'points' => 16, 'allowed_roles' => ['all']],
                        'impressive' => ['name_ar' => 'إنجاز استثنائي مبهر', 'name_en' => 'Impressive Achievement', 'points' => 32, 'allowed_roles' => ['all']],
                        'employee_of_month' => ['name_ar' => 'موظف الشهر المتميز', 'name_en' => 'Employee of the Month', 'points' => 48, 'allowed_roles' => ['super-admin', 'hr-admin', 'department-manager']],
                        'badge' => ['name_ar' => 'وسام القيادة والإلهام', 'name_en' => 'Inspirational Leadership Badge', 'points' => 60, 'allowed_roles' => ['super-admin', 'hr-admin']],
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'key' => 'award_tiers',
                    'value' => json_encode([
                        'bronze' => ['name_ar' => 'الجائزة البرونزية', 'name_en' => 'Bronze Award', 'points' => 250, 'cash_amount' => 25000],
                        'silver' => ['name_ar' => 'الجائزة الفضية', 'name_en' => 'Silver Award', 'points' => 500, 'cash_amount' => 50000],
                        'gold' => ['name_ar' => 'الجائزة الذهبية', 'name_en' => 'Gold Award', 'points' => 1000, 'cash_amount' => 100000],
                        'platinum' => ['name_ar' => 'الجائزة البلاتينية', 'name_en' => 'Platinum Award', 'points' => 2500, 'cash_amount' => 250000],
                        'year_end' => ['name_ar' => 'جائزة ختام العام التقديرية', 'name_en' => 'Year-End Distinction', 'points' => 5000, 'cash_amount' => 500000],
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            ]);
        }

        // Add engagement points tracking to users if not present
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'engagement_points_balance')) {
                $table->integer('engagement_points_balance')->default(50)->after('currency');
            }
            if (!Schema::hasColumn('users', 'engagement_points_spent_month')) {
                $table->integer('engagement_points_spent_month')->default(0)->after('engagement_points_balance');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kudos_settings');
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'engagement_points_balance')) {
                $table->dropColumn(['engagement_points_balance', 'engagement_points_spent_month']);
            }
        });
    }
};

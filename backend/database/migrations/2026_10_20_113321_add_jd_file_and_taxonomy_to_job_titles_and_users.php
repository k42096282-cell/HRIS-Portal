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
        Schema::table('job_titles_registry', function (Blueprint $table) {
            if (!Schema::hasColumn('job_titles_registry', 'jd_file_url')) {
                $table->string('jd_file_url')->nullable()->after('default_direct_manager_title_id');
            }
            if (!Schema::hasColumn('job_titles_registry', 'jd_file_name')) {
                $table->string('jd_file_name')->nullable()->after('jd_file_url');
            }
            if (!Schema::hasColumn('job_titles_registry', 'position_id')) {
                $table->foreignId('position_id')->nullable()->after('default_direct_manager_title_id')->constrained('positions')->nullOnDelete();
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'administration')) {
                $table->string('administration')->nullable()->after('company_id'); // الإدارة
            }
            if (!Schema::hasColumn('users', 'department')) {
                $table->string('department')->nullable()->after('administration'); // القسم
            }
            if (!Schema::hasColumn('users', 'section')) {
                $table->string('section')->nullable()->after('department'); // الشعبة
            }
            if (!Schema::hasColumn('users', 'unit')) {
                $table->string('unit')->nullable()->after('section'); // الوحدة
            }
            if (!Schema::hasColumn('users', 'job_grade')) {
                $table->string('job_grade')->nullable()->after('unit'); // المرتبة / الدرجة الوظيفية
            }
            if (!Schema::hasColumn('users', 'job_title_registry_id')) {
                $table->foreignId('job_title_registry_id')->nullable()->after('position_id')->constrained('job_titles_registry')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'job_title_registry_id')) {
                $table->dropForeign(['job_title_registry_id']);
                $table->dropColumn('job_title_registry_id');
            }
            $cols = ['administration', 'department', 'section', 'unit', 'job_grade'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('job_titles_registry', function (Blueprint $table) {
            if (Schema::hasColumn('job_titles_registry', 'position_id')) {
                $table->dropForeign(['position_id']);
                $table->dropColumn('position_id');
            }
            if (Schema::hasColumn('job_titles_registry', 'jd_file_url')) {
                $table->dropColumn('jd_file_url');
            }
            if (Schema::hasColumn('job_titles_registry', 'jd_file_name')) {
                $table->dropColumn('jd_file_name');
            }
        });
    }
};

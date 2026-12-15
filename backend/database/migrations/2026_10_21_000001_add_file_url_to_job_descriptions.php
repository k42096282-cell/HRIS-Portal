<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_descriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('job_descriptions', 'file_url')) {
                $table->string('file_url', 500)->nullable()->after('required_skills');
            }
            if (!Schema::hasColumn('job_descriptions', 'file_name')) {
                $table->string('file_name', 255)->nullable()->after('file_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_descriptions', function (Blueprint $table) {
            if (Schema::hasColumn('job_descriptions', 'file_name')) {
                $table->dropColumn('file_name');
            }
            if (Schema::hasColumn('job_descriptions', 'file_url')) {
                $table->dropColumn('file_url');
            }
        });
    }
};

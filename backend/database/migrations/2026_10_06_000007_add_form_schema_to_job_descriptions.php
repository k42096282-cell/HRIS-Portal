<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('job_descriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('job_descriptions', 'form_schema_json')) {
                $table->json('form_schema_json')->nullable()->comment('Dynamic JD form field schema for position-specific templates');
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_descriptions', function (Blueprint $table) {
            if (Schema::hasColumn('job_descriptions', 'form_schema_json')) {
                $table->dropColumn('form_schema_json');
            }
        });
    }
};

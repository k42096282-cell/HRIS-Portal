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
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('category')->default('operational')->after('type'); // approval, informational, compliance, disciplinary, recognition
            $table->string('priority')->default('normal')->after('category'); // urgent, high, normal, low
            $table->timestamp('expires_at')->nullable()->after('actioned_at');
            
            $table->index(['user_id', 'category']);
            $table->index(['user_id', 'priority']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'category']);
            $table->dropIndex(['user_id', 'priority']);
            $table->dropColumn(['category', 'priority', 'expires_at']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Enhance kudos table for Taqdeer Recognition Platform
        Schema::table('kudos', function (Blueprint $table) {
            if (!Schema::hasColumn('kudos', 'category')) {
                // thank_you (8), good_job (16), impressive (32), employee_of_month (48), badge (60)
                $table->string('category')->default('thank_you')->after('core_value');
            }
            if (!Schema::hasColumn('kudos', 'points')) {
                $table->integer('points')->default(8)->after('category');
            }
            if (!Schema::hasColumn('kudos', 'likes_count')) {
                $table->integer('likes_count')->default(0)->after('points');
            }
            if (!Schema::hasColumn('kudos', 'team_members_json')) {
                $table->json('team_members_json')->nullable()->after('likes_count');
            }
            if (!Schema::hasColumn('kudos', 'badge_type')) {
                // e.g. "Efficiency Driver", "Achiever", "Team Player"
                $table->string('badge_type')->nullable()->after('team_members_json');
            }
            if (!Schema::hasColumn('kudos', 'image_url')) {
                $table->string('image_url')->nullable()->after('badge_type');
            }
        });

        // 2. Table for Kudos Comments & Likes
        if (!Schema::hasTable('kudo_likes')) {
            Schema::create('kudo_likes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kudo_id')->constrained('kudos')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['kudo_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('kudo_comments')) {
            Schema::create('kudo_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kudo_id')->constrained('kudos')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('comment');
                $table->timestamps();
            });
        }

        // 3. Table for Taqdeer Points Redemption
        if (!Schema::hasTable('kudo_redemptions')) {
            Schema::create('kudo_redemptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('tier'); // bronze (250 pts = 25k), silver (500 pts = 50k), gold (1000 pts = 100k), platinum (2500 pts = 250k), year_end (5000 pts = 500k)
                $table->integer('points_spent');
                $table->decimal('cash_amount_syp', 12, 2);
                $table->string('status')->default('pending'); // pending, processed, paid
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }

        // 4. Enhance announcements table for media attachments & document details
        Schema::table('announcements', function (Blueprint $table) {
            if (!Schema::hasColumn('announcements', 'pdf_file_url')) {
                $table->string('pdf_file_url')->nullable()->after('content');
            }
            if (!Schema::hasColumn('announcements', 'pdf_file_name')) {
                $table->string('pdf_file_name')->nullable()->after('pdf_file_url');
            }
            if (!Schema::hasColumn('announcements', 'image_url')) {
                $table->string('image_url')->nullable()->after('pdf_file_name');
            }
            if (!Schema::hasColumn('announcements', 'summary')) {
                $table->text('summary')->nullable()->after('title');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kudo_redemptions');
        Schema::dropIfExists('kudo_comments');
        Schema::dropIfExists('kudo_likes');

        Schema::table('kudos', function (Blueprint $table) {
            $table->dropColumn(['category', 'points', 'likes_count', 'team_members_json', 'badge_type', 'image_url']);
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn(['pdf_file_url', 'pdf_file_name', 'image_url', 'summary']);
        });
    }
};

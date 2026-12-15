<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function hasIndex(string $table, string $indexName): bool
    {
        $indexes = DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$indexName]);
        return count($indexes) > 0;
    }

    public function up(): void
    {
        if (!$this->hasIndex('users', 'idx_users_company_status')) {
            Schema::table('users', fn($t) => $t->index(['company_id', 'status'], 'idx_users_company_status'));
        }

        if (!$this->hasIndex('attendance', 'idx_attendance_user_date')) {
            Schema::table('attendance', fn($t) => $t->index(['user_id', 'date'], 'idx_attendance_user_date'));
        }
        if (!$this->hasIndex('attendance', 'idx_attendance_status_date')) {
            Schema::table('attendance', fn($t) => $t->index(['status', 'date'], 'idx_attendance_status_date'));
        }

        if (!$this->hasIndex('leaves', 'idx_leaves_user_status')) {
            Schema::table('leaves', fn($t) => $t->index(['user_id', 'status'], 'idx_leaves_user_status'));
        }
        if (!$this->hasIndex('leaves', 'idx_leaves_supervisor_status')) {
            Schema::table('leaves', fn($t) => $t->index(['supervisor_id', 'status'], 'idx_leaves_supervisor_status'));
        }
        if (!$this->hasIndex('leaves', 'idx_leaves_dates')) {
            Schema::table('leaves', fn($t) => $t->index(['start_date', 'end_date'], 'idx_leaves_dates'));
        }

        if (!$this->hasIndex('financial_advances', 'idx_advances_user_status')) {
            Schema::table('financial_advances', fn($t) => $t->index(['user_id', 'status'], 'idx_advances_user_status'));
        }
        if (!$this->hasIndex('financial_advances', 'idx_advances_company_status')) {
            Schema::table('financial_advances', fn($t) => $t->index(['company_id', 'status'], 'idx_advances_company_status'));
        }
        if (!$this->hasIndex('financial_advances', 'idx_advances_mgr_status')) {
            Schema::table('financial_advances', fn($t) => $t->index(['manager_approved_by', 'status'], 'idx_advances_mgr_status'));
        }

        if (!$this->hasIndex('notifications', 'idx_notifications_user_read')) {
            Schema::table('notifications', fn($t) => $t->index(['user_id', 'read_at'], 'idx_notifications_user_read'));
        }
        if (!$this->hasIndex('notifications', 'idx_notifications_user_action')) {
            Schema::table('notifications', fn($t) => $t->index(['user_id', 'requires_action', 'action_status'], 'idx_notifications_user_action'));
        }

        if (!$this->hasIndex('audit_logs', 'idx_audit_event_created')) {
            Schema::table('audit_logs', fn($t) => $t->index(['event_type', 'created_at'], 'idx_audit_event_created'));
        }
    }

    public function down(): void
    {
        // Safe down
    }
};

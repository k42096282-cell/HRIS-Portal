<?php
namespace App\Actions\Audit;
use App\Models\AuditLog;
class GetAuditLogsAction {
    public function execute($filters = []) {
        $query = AuditLog::query();
        if(isset($filters["event_type"])) $query->where("event_type", $filters["event_type"]);
        if(isset($filters["user_id"])) $query->where("user_id", $filters["user_id"]);
        if(isset($filters["auditable_type"])) $query->where("auditable_type", $filters["auditable_type"]);
        return $query->latest()->paginate(15);
    }
}
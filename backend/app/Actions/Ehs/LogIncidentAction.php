<?php
namespace App\Actions\Ehs;
use App\Models\EhsIncident;
class LogIncidentAction {
    public function execute(array $data, int $userId, int $companyId) {
        $data["reported_by_user_id"] = $userId;
        $data["company_id"] = $companyId;
        $data["status"] = "reported";
        return EhsIncident::create($data);
    }
}
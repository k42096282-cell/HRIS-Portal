<?php
namespace App\Actions\Helpdesk;
use App\Models\Ticket;
class CreateTicketAction {
    public function execute(array $data, int $userId) {
        $data["user_id"] = $userId;
        // Basic SLA Logic
        $sla = ["urgent" => 4, "high" => 12, "medium" => 24, "low" => 48];
        $hours = $sla[strtolower($data["priority"] ?? "medium")] ?? 24;
        $data["due_date"] = now()->addHours($hours);
        return Ticket::create($data);
    }
}
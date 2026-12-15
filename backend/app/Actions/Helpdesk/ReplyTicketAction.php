<?php
namespace App\Actions\Helpdesk;
use App\Models\Ticket;
use App\Models\TicketReply;
class ReplyTicketAction {
    public function execute(Ticket $ticket, array $data, int $userId) {
        $data["ticket_id"] = $ticket->id;
        $data["user_id"] = $userId;
        return TicketReply::create($data);
    }
}
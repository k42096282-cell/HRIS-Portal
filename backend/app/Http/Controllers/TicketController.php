<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Ticket;
use App\Actions\Helpdesk\CreateTicketAction;
use App\Actions\Helpdesk\ReplyTicketAction;
class TicketController extends Controller {
    public function index(Request $request) { return response()->json(Ticket::where("user_id", $request->user()->id)->get()); }
    public function store(Request $request, CreateTicketAction $action) {
        $validated = $request->validate(["subject" => "required", "description" => "required", "priority" => "required"]);
        return response()->json($action->execute($validated, $request->user()->id));
    }
    public function show(Ticket $ticket) { return response()->json($ticket->load("replies")); }
    public function reply(Request $request, Ticket $ticket, ReplyTicketAction $action) {
        $validated = $request->validate(["message" => "required|string", "is_internal_note" => "boolean"]);
        return response()->json($action->execute($ticket, $validated, $request->user()->id));
    }
    public function close(Ticket $ticket) { $ticket->update(["status" => "closed"]); return response()->json($ticket); }
}
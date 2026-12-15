<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\UserInsuranceCard;
use App\Models\EhsIncident;
use App\Actions\Ehs\LogIncidentAction;
class EhsInsuranceController extends Controller {
    public function insuranceCards(Request $request) { return response()->json(UserInsuranceCard::where("user_id", $request->user()->id)->with("policy")->get()); }
    public function incidents() { return response()->json(EhsIncident::all()); }
    public function logIncident(Request $request, LogIncidentAction $action) {
        $validated = $request->validate([
            "incident_type" => "required|string",
            "severity" => "required|string",
            "incident_date" => "required|date",
            "location" => "required|string",
            "description" => "required|string"
        ]);
        return response()->json($action->execute($validated, $request->user()->id, $request->user()->company_id));
    }
}
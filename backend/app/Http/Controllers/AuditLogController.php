<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Actions\Audit\GetAuditLogsAction;
class AuditLogController extends Controller {
    public function index(Request $request, GetAuditLogsAction $action) {
        if(!$request->user()->isSuperAdmin()) return response()->json(["error" => "Unauthorized"], 403);
        return response()->json($action->execute($request->all()));
    }
}
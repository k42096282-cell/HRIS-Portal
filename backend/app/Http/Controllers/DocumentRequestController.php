<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\DocumentRequest;
use App\Actions\Documents\GenerateDocumentRequestAction;
use App\Actions\Documents\ApproveDocumentAction;
class DocumentRequestController extends Controller {
    public function index(Request $request) { return response()->json(DocumentRequest::where("user_id", $request->user()->id)->get()); }
    public function store(Request $request, GenerateDocumentRequestAction $action) {
        $validated = $request->validate([
            "document_type" => "required|string",
            "purpose" => "required|string"
        ]);
        return response()->json($action->execute($validated, $request->user()->id, $request->user()->company_id));
    }
    public function approve(Request $request, DocumentRequest $documentRequest, ApproveDocumentAction $action) {
        return response()->json($action->execute($documentRequest, $request->user()->id));
    }
    public function verify($token) {
        $doc = DocumentRequest::with("user")->where("verification_token", $token)->where("status", "approved")->first();
        if(!$doc) return response()->json(["valid" => false], 404);
        return response()->json(["valid" => true, "document" => $doc]);
    }
}
<?php
namespace App\Actions\Documents;
use App\Models\DocumentRequest;
use App\Services\AuditLoggerService;
use Illuminate\Support\Str;
class GenerateDocumentRequestAction {
    public function __construct(protected AuditLoggerService $logger) {}
    public function execute(array $data, int $userId, int $companyId) {
        $data["user_id"] = $userId;
        $data["company_id"] = $companyId;
        $data["verification_token"] = Str::random(64);
        $data["status"] = "pending";
        $request = DocumentRequest::create($data);
        $this->logger->log("document_requested", $request, "Document requested", $userId);
        return $request;
    }
}
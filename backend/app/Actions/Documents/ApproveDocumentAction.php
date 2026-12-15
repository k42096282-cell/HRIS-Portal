<?php
namespace App\Actions\Documents;
use App\Models\DocumentRequest;
use App\Services\AuditLoggerService;
class ApproveDocumentAction {
    public function __construct(protected AuditLoggerService $logger) {}
    public function execute(DocumentRequest $request, int $approverId) {
        $request->update(["status" => "approved", "issued_at" => now(), "approved_by" => $approverId]);
        $this->logger->log("document_approved", $request, "Document approved", $approverId);
        return $request;
    }
}
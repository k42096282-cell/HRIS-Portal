<?php

namespace App\Actions\Advances;

use App\Models\FinancialAdvance;
use App\Models\User;
use App\Services\AuditLoggerService;

class ApproveAdvanceAction
{
    public function __construct(private AuditLoggerService $auditLogger)
    {
    }

    public function execute(FinancialAdvance $advance, User $approver, string $status, ?float $approvedAmount = null): FinancialAdvance
    {
        $advance->status = $status;
        $advance->approved_by = $approver->id;
        $advance->approved_at = now();

        if ($status === 'approved') {
            $advance->approved_amount = $approvedAmount ?? $advance->requested_amount;
            $advance->monthly_installment = $advance->approved_amount / $advance->installments_count;
        }

        $advance->save();

        $logEvent = $status === 'approved' ? 'ADVANCE_APPROVED' : 'ADVANCE_REJECTED';
        $this->auditLogger->log($approver, $logEvent, ucfirst($status) . " advance request #{$advance->id}");

        return $advance;
    }
}

<?php

namespace App\Actions\Advances;

use App\Models\FinancialAdvance;
use App\Models\User;
use App\Services\AuditLoggerService;
use App\Services\NotificationService;

class SubmitAdvanceAction
{
    public function __construct(
        private AuditLoggerService $auditLogger,
        private NotificationService $notificationService
    ) {
    }

    public function execute(User $user, array $data): FinancialAdvance
    {
        $reqType = $data['request_type'] ?? 'advance';
        $installments = $reqType === 'advance' ? 1 : (int)($data['installments_count'] ?? 1);

        // Convert 'YYYY-MM' format to 'YYYY-MM-01' for MySQL DATE column
        $startMonth = $data['start_deduction_month'];
        if (preg_match('/^\d{4}-\d{2}$/', $startMonth)) {
            $startMonth = $startMonth . '-01';
        }

        $advance = FinancialAdvance::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'request_type' => $reqType,
            'requested_amount' => $data['requested_amount'],
            'installments_count' => $installments,
            'monthly_installment' => $data['requested_amount'] / $installments,
            'reason' => $data['reason'],
            'start_deduction_month' => $startMonth,
            'status' => 'pending',
        ]);

        $this->auditLogger->log($user, 'ADVANCE_SUBMITTED', "Submitted {$reqType} request #{$advance->id} for {$data['requested_amount']}");

        // Send Approval Notification Card to Direct Manager (if exists) or HR
        $targetRecipient = $user->directManager;
        if ($targetRecipient) {
            $this->notificationService->sendApprovalRequest(
                recipient: $targetRecipient,
                applicant: $user,
                type: 'advance_request',
                title: ($reqType === 'advance' ? 'طلب سلفة مالية: ' : 'طلب قرض شخصي: ') . $user->name,
                message: "تقدم الموظف {$user->name} بطلب {$reqType} بمبلغ {$data['requested_amount']} لتبدأ الخصم من شهر {$data['start_deduction_month']}. يتطلب موافقتك.",
                targetType: 'FinancialAdvance',
                targetId: $advance->id,
                metadata: [
                    'request_type' => $reqType,
                    'amount' => $data['requested_amount'],
                    'installments' => $installments,
                    'start_month' => $data['start_deduction_month'],
                    'reason' => $data['reason'],
                ],
                actionUrl: '/advances'
            );
        } else {
            // Direct to HR
            $hrUsers = User::whereHas('role', function ($q) {
                $q->where('name', 'HR Admin');
            })->orWhereJsonContains('individual_permissions_json', 'advances.approve')->get();

            foreach ($hrUsers as $hrUser) {
                $this->notificationService->sendApprovalRequest(
                    recipient: $hrUser,
                    applicant: $user,
                    type: 'advance_request',
                    title: ($reqType === 'advance' ? 'طلب سلفة مالية جديد: ' : 'طلب قرض جديد: ') . $user->name,
                    message: "تقدم الموظف {$user->name} بطلب {$reqType} بمبلغ {$data['requested_amount']}. يتطلب مراجعة واعتماد الموارد البشرية.",
                    targetType: 'FinancialAdvance',
                    targetId: $advance->id,
                    metadata: [
                        'request_type' => $reqType,
                        'amount' => $data['requested_amount'],
                        'installments' => $installments,
                        'start_month' => $data['start_deduction_month'],
                        'reason' => $data['reason'],
                    ],
                    actionUrl: '/advances'
                );
            }
        }

        return $advance;
    }
}

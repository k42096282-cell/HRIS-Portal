<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FinancialAdvanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $currencySymbol = ($this->currency === 'SYP' ? 'ل.س ' : '$ ');

        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'requested_amount' => (float)$this->requested_amount,
            'currency' => $this->currency ?? 'SYP',
            'requested_amount_formatted' => $currencySymbol . number_format((float)$this->requested_amount, 2),
            'approved_amount' => $this->approved_amount ? (float)$this->approved_amount : null,
            'approved_amount_formatted' => $this->approved_amount ? ($currencySymbol . number_format((float)$this->approved_amount, 2)) : null,
            'installments_count' => $this->installments_count,
            'monthly_installment' => (float)$this->monthly_installment,
            'monthly_installment_formatted' => $currencySymbol . number_format((float)$this->monthly_installment, 2),
            'start_deduction_month' => $this->start_deduction_month,
            'reason' => $this->reason,
            'status' => $this->status,
            'manager_approved_by' => $this->manager_approved_by,
            'manager_approved_at' => $this->manager_approved_at,
            'dept_manager_approved_by' => $this->dept_manager_approved_by,
            'dept_manager_approved_at' => $this->dept_manager_approved_at,
            'hr_approved_by' => $this->hr_approved_by,
            'hr_approved_at' => $this->hr_approved_at,
            'payment_voucher_no' => $this->payment_voucher_no,
            'payment_voucher_issued_at' => $this->payment_voucher_issued_at,
            'treasury_notified_at' => $this->treasury_notified_at,
            'created_at' => $this->created_at,
        ];
    }
}

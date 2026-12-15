<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Advances\ApproveAdvanceAction;
use App\Actions\Advances\SubmitAdvanceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Advances\SubmitAdvanceRequest;
use App\Http\Resources\FinancialAdvanceResource;
use App\Models\FinancialAdvance;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FinancialAdvanceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = FinancialAdvance::with([
            'user:id,name,employee_id,company_id,department,basic_salary',
            'managerApprover:id,name,employee_id',
            'deptManagerApprover:id,name,employee_id',
            'hrApprover:id,name,employee_id'
        ]);

        if (!$user->isHrAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere('manager_approved_by', $user->id)
                  ->orWhere('dept_manager_approved_by', $user->id);
            });
        }

        return FinancialAdvanceResource::collection($query->latest()->paginate());
    }

    public function store(SubmitAdvanceRequest $request, SubmitAdvanceAction $action)
    {
        $advance = $action->execute($request->user(), $request->validated());

        return new FinancialAdvanceResource($advance->load('user'));
    }

    /**
     * Direct Supervisor / Manager approval
     */
    public function managerApprove(Request $request, FinancialAdvance $advance): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:approved,rejected',
            'rejection_reason' => 'required_if:action,rejected|nullable|string|max:500',
        ]);

        if ($validated['action'] === 'approved') {
            $advance->update([
                'manager_approved_by' => $request->user()->id,
                'manager_approved_at' => now(),
            ]);
            return response()->json(['message' => 'Direct supervisor approval recorded. Forwarded to Department Manager.']);
        } else {
            $advance->update([
                'status' => 'rejected',
                'reason' => ($advance->reason ? $advance->reason . ' | ' : '') . 'Rejected by Supervisor: ' . ($validated['rejection_reason'] ?? ''),
            ]);
            return response()->json(['message' => 'Advance request rejected by supervisor.']);
        }
    }

    /**
     * Department Manager approval
     */
    public function deptManagerApprove(Request $request, FinancialAdvance $advance): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:approved,rejected',
            'rejection_reason' => 'required_if:action,rejected|nullable|string|max:500',
        ]);

        if ($validated['action'] === 'approved') {
            $advance->update([
                'dept_manager_approved_by' => $request->user()->id,
                'dept_manager_approved_at' => now(),
            ]);
            return response()->json(['message' => 'Department manager approval recorded. Forwarded to HR Department.']);
        } else {
            $advance->update([
                'status' => 'rejected',
                'reason' => ($advance->reason ? $advance->reason . ' | ' : '') . 'Rejected by Dept Manager: ' . ($validated['rejection_reason'] ?? ''),
            ]);
            return response()->json(['message' => 'Advance request rejected by department manager.']);
        }
    }

    /**
     * Financial Director / CFO approval
     */
    public function cfoApprove(Request $request, FinancialAdvance $advance): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:approved,rejected',
            'rejection_reason' => 'required_if:action,rejected|nullable|string|max:500',
        ]);

        if ($validated['action'] === 'approved') {
            $advance->update([
                'cfo_approved_by' => $request->user()->id,
                'cfo_approved_at' => now(),
            ]);

            // If loan, forward to CEO; if advance, generate disbursement order
            if ($advance->request_type === 'loan') {
                return response()->json(['message' => 'تمت موافقة المدير المالي على طلب القرض بنجاح، وتم تمريره لاعتماد الرئيس التنفيذي (CEO).']);
            }

            $voucherNo = 'PV-' . date('Ym') . '-' . str_pad($advance->id, 4, '0', STR_PAD_LEFT);
            $advance->update([
                'status' => 'approved',
                'approved_amount' => $advance->requested_amount,
                'payment_voucher_no' => $voucherNo,
                'payment_voucher_issued_at' => now(),
                'treasury_notified_at' => now(),
            ]);

            return response()->json(['message' => "تم اعتماد السلفة وإصدار أمر الصرف رقم {$voucherNo} إلى الصندوق والقسم المالي."]);
        } else {
            $advance->update([
                'status' => 'rejected',
                'reason' => ($advance->reason ? $advance->reason . ' | ' : '') . 'Rejected by CFO: ' . ($validated['rejection_reason'] ?? ''),
            ]);
            return response()->json(['message' => 'تم رفض الطلب من قبل المدير المالي.']);
        }
    }

    /**
     * CEO approval for loans
     */
    public function ceoApprove(Request $request, FinancialAdvance $advance): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:approved,rejected',
            'rejection_reason' => 'required_if:action,rejected|nullable|string|max:500',
        ]);

        if ($validated['action'] === 'approved') {
            $voucherNo = 'LOAN-' . date('Ym') . '-' . str_pad($advance->id, 4, '0', STR_PAD_LEFT);
            $advance->update([
                'ceo_approved_by' => $request->user()->id,
                'ceo_approved_at' => now(),
                'status' => 'approved',
                'approved_amount' => $advance->requested_amount,
                'payment_voucher_no' => $voucherNo,
                'payment_voucher_issued_at' => now(),
                'treasury_notified_at' => now(),
            ]);
            return response()->json(['message' => "تم اعتماد القرض من الرئيس التنفيذي بنجاح وصدر أمر الصرف رقم {$voucherNo} إلى الصندوق."]);
        } else {
            $advance->update([
                'status' => 'rejected',
                'reason' => ($advance->reason ? $advance->reason . ' | ' : '') . 'Rejected by CEO: ' . ($validated['rejection_reason'] ?? ''),
            ]);
            return response()->json(['message' => 'تم رفض طلب القرض من الرئيس التنفيذي.']);
        }
    }

    /**
     * HR approval and Payment Voucher Issuance to Treasury / Cashier
     */
    public function hrIssueVoucher(Request $request, FinancialAdvance $advance): JsonResponse
    {
        if (!$request->user()->isHrAdmin()) {
            abort(403, 'Unauthorized. Only HR Admin can issue treasury payment vouchers.');
        }

        $validated = $request->validate([
            'approved_amount' => 'required|numeric|min:500',
            'installments_count' => 'nullable|integer|min:1|max:24',
        ]);

        $approvedAmount = (float)$validated['approved_amount'];
        $installments = (int)($validated['installments_count'] ?? $advance->installments_count);
        $voucherNo = 'PV-' . date('Ym') . '-' . str_pad($advance->id, 4, '0', STR_PAD_LEFT);

        $advance->update([
            'status' => 'approved',
            'approved_amount' => $approvedAmount,
            'installments_count' => $installments,
            'monthly_installment' => $approvedAmount / $installments,
            'approved_by' => $request->user()->id,
            'hr_approved_by' => $request->user()->id,
            'hr_approved_at' => now(),
            'payment_voucher_no' => $voucherNo,
            'payment_voucher_issued_at' => now(),
            'treasury_notified_at' => now(),
        ]);

        return response()->json([
            'message' => "Payment Voucher {$voucherNo} issued successfully! Notification and disbursement order dispatched to Treasury/Cashier.",
            'advance' => new FinancialAdvanceResource($advance->fresh(['user', 'managerApprover', 'deptManagerApprover', 'hrApprover'])),
        ]);
    }
}

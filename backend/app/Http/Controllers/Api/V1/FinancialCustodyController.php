<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FinancialCustody;
use App\Models\CustodyOperation;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinancialCustodyController extends Controller
{
    /**
     * List user custodies or company-wide custodies for Finance / SuperAdmin
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isFinance = $user->isSuperAdmin() || $user->isHrAdmin() || $user->hasPermission('finance.custody_manage');

        $query = FinancialCustody::with([
            'user:id,name,employee_id,department,company_id',
            'directManager:id,name',
            'financeManager:id,name',
            'operations',
        ]);

        if (!$isFinance) {
            $query->where('user_id', $user->id);
        } else {
            if ($request->filled('user_id')) {
                $query->where('user_id', $request->input('user_id'));
            }
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }
        }

        $custodies = $query->latest()->paginate(20);

        // Overall statistics
        $stats = [
            'total_active_custodies' => FinancialCustody::where('status', 'active')->count(),
            'total_allocated_amount' => FinancialCustody::where('status', 'active')->sum('total_amount'),
            'unsettled_operations_count' => CustodyOperation::whereIn('status', ['pending_manager', 'pending_finance_mgr', 'pending_preparation'])->count(),
        ];

        return response()->json([
            'custodies' => $custodies,
            'stats' => $stats,
        ]);
    }

    /**
     * Issue New Custody Request
     * Workflow: Employee -> Direct Manager -> Finance Manager -> Finance Disburses
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'type' => 'required|in:permanent,temporary',
            'total_amount' => 'required|numeric|min:1000',
            'currency' => 'nullable|in:SYP,USD',
            'purpose' => 'required|string|min:5',
        ]);

        $custodyNumber = 'CUST-' . date('Y') . '-' . str_pad((string)random_int(100, 9999), 4, '0', STR_PAD_LEFT);

        $custody = FinancialCustody::create([
            'custody_number' => $custodyNumber,
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'type' => $validated['type'],
            'total_amount' => $validated['total_amount'],
            'current_balance' => 0, // 0 until disbursed by finance
            'currency' => $validated['currency'] ?? 'SYP',
            'purpose' => $validated['purpose'],
            'status' => 'pending_manager',
            'direct_manager_id' => $user->direct_manager_id,
        ]);

        // Notify direct manager
        if ($user->direct_manager_id) {
            Notification::create([
                'user_id' => $user->direct_manager_id,
                'sender_id' => $user->id,
                'type' => 'custody_request',
                'category' => 'approvals',
                'priority' => 'important',
                'title' => 'طلب عهدة نقدية جديدة',
                'message' => "قام الموظف {$user->name} بتقديم طلب عهدة نقدية بمبلغ {$validated['total_amount']} {$custody->currency} لغرض: {$validated['purpose']}",
                'requires_action' => true,
                'action_type' => 'approve_reject',
                'action_url' => '/custodies',
                'action_status' => 'pending',
            ]);
        }

        return response()->json([
            'message' => 'تم رفع طلب العهدة النقدية بنجاح إلى مسؤولك المباشر.',
            'custody' => $custody,
        ], 201);
    }

    /**
     * Submit Operation on Custody (Settlement, Refill, Increase/Decrease, Closure)
     */
    public function submitOperation(Request $request, FinancialCustody $custody): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'operation_type' => 'required|in:increase_limit,decrease_limit,settlement,refill,closure',
            'amount' => 'required|numeric|min:0',
            'new_limit' => 'nullable|numeric|min:0',
            'description' => 'required|string',
            'invoices_json' => 'nullable|array',
            'invoices' => 'nullable|array',
            'invoices.*' => 'file|mimes:jpg,jpeg,png,pdf,webp|max:10240',
        ]);

        // Prevent settlement amount from exceeding available custody balance
        if ($validated['operation_type'] === 'settlement' && (float)$validated['amount'] > (float)$custody->current_balance) {
            return response()->json([
                'message' => "مبلغ التسوية ({$validated['amount']}) يتجاوز الرصيد المتاح في العهدة ({$custody->current_balance}).",
            ], 422);
        }

        $uploadedInvoices = $validated['invoices_json'] ?? [];
        if ($request->hasFile('invoices')) {
            foreach ($request->file('invoices') as $file) {
                $path = $file->store('custody_invoices', 'public');
                $uploadedInvoices[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'url' => '/storage/' . $path,
                    'uploaded_at' => now()->toIso8601String(),
                    'uploaded_by' => $user->id,
                ];
            }
        }

        $opNumber = 'COP-' . date('Y') . '-' . str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

        $operation = CustodyOperation::create([
            'custody_id' => $custody->id,
            'user_id' => $user->id,
            'operation_number' => $opNumber,
            'operation_type' => $validated['operation_type'],
            'amount' => $validated['amount'],
            'new_limit' => $validated['new_limit'] ?? null,
            'description' => $validated['description'],
            'invoices_json' => $uploadedInvoices,
            'status' => 'pending_manager',
            'manager_id' => $user->direct_manager_id,
        ]);

        // Notify Direct Manager
        if ($user->direct_manager_id) {
            Notification::create([
                'user_id' => $user->direct_manager_id,
                'sender_id' => $user->id,
                'type' => 'custody_operation',
                'category' => 'approvals',
                'priority' => 'important',
                'title' => 'طلب تسوية / عملية على عهدة مالية',
                'message' => "طلب ({$validated['operation_type']}) على العهدة {$custody->custody_number} بمبلغ {$validated['amount']}",
                'requires_action' => true,
                'action_type' => 'approve_reject',
                'action_url' => '/custodies',
                'action_status' => 'pending',
            ]);
        }

        return response()->json([
            'message' => 'تم تسجيل العملية ورفعها للاعتماد بنجاح.',
            'operation' => $operation,
        ], 201);
    }

    /**
     * Manager Approval (Level 1)
     */
    public function approveManager(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $custody = FinancialCustody::findOrFail($id);

        $custody->update([
            'status' => 'pending_finance_mgr',
            'direct_manager_id' => $user->id,
            'direct_manager_approved_at' => now(),
        ]);

        // Notify Finance Managers / Super Admin
        $financeApprovers = User::whereHas('role', function ($q) {
            $q->whereIn('slug', ['super-admin', 'finance-manager', 'hr-admin']);
        })->get();

        foreach ($financeApprovers as $approver) {
            Notification::create([
                'user_id' => $approver->id,
                'sender_id' => $user->id,
                'type' => 'custody_finance_approval',
                'category' => 'approvals',
                'priority' => 'important',
                'title' => 'اعتماد طلب عهدة نقدية (المدير المالي)',
                'message' => "تم اعتماد العهدة {$custody->custody_number} من المدير المباشر، بانتظار موافقة الإدارة المالية.",
                'requires_action' => true,
                'action_type' => 'approve_reject',
                'action_url' => '/custodies',
                'action_status' => 'pending',
            ]);
        }

        return response()->json(['message' => 'تمت موافقة المسؤول المباشر وتم توجيه الطلب للمدير المالي.']);
    }

    /**
     * Finance Manager Approval (Level 2)
     */
    public function approveFinanceManager(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $custody = FinancialCustody::findOrFail($id);

        $custody->update([
            'status' => 'pending_disbursement',
            'finance_manager_id' => $user->id,
            'finance_manager_approved_at' => now(),
        ]);

        return response()->json(['message' => 'تم اعتماد العهدة من المدير المالي، والطلب الآن لدى قسم الحسابات/الخزينة للصرف.']);
    }

    /**
     * Finance Department Disbursement / Execution (Level 3 - Prep & Disburse)
     */
    public function disburse(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $custody = FinancialCustody::findOrFail($id);

        $custody->update([
            'status' => 'active',
            'current_balance' => $custody->total_amount,
            'disbursed_by' => $user->id,
            'disbursed_at' => now(),
        ]);

        Notification::create([
            'user_id' => $custody->user_id,
            'sender_id' => $user->id,
            'type' => 'custody_disbursed',
            'category' => 'information',
            'priority' => 'important',
            'title' => 'تم صرف العهدة النقدية',
            'message' => "تم تجهيز وصرف مبلغ العهدة {$custody->total_amount} {$custody->currency} لحسابك.",
            'requires_action' => false,
            'action_url' => '/custodies',
        ]);

        return response()->json(['message' => 'تم صرف العهدة النقدية بنجاح وتفعيل رصيد الموظف.']);
    }

    /**
     * Close Custody
     */
    public function close(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $custody = FinancialCustody::findOrFail($id);

        $custody->update([
            'status' => 'closed',
            'current_balance' => 0,
            'closed_by' => $user->id,
            'closed_at' => now(),
        ]);

        return response()->json(['message' => 'تم إغلاق وتصفية العهدة النقدية بنجاح.']);
    }
}

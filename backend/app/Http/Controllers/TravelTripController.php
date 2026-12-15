<?php

namespace App\Http\Controllers;

use App\Models\TravelTrip;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TravelTripController extends Controller
{
    /**
     * List user trips or company trips for Managers & Finance
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isFinance = $user->isSuperAdmin() || $user->hasPermission('finance.travel_manage');
        $isHR = $user->isHrAdmin(); // Read-only for HR

        $query = TravelTrip::with(['user:id,name,employee_id,department,company_id']);

        if (!$isFinance && !$isHR) {
            $query->where('user_id', $user->id);
        } else {
            if ($request->filled('user_id')) {
                $query->where('user_id', $request->input('user_id'));
            }
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }
        }

        $trips = $query->latest()->paginate(20);

        // Unsettled travel advances
        $unsettledAdvances = TravelTrip::where('user_id', $user->id)
            ->where('status', 'finance_approved')
            ->where('actual_cost', 0)
            ->get();

        return response()->json([
            'trips' => $trips,
            'unsettled_advances' => $unsettledAdvances,
        ]);
    }

    /**
     * Store new Travel Mission / Advance Request
     * Workflow: Employee -> Direct Manager -> Finance Manager -> Preparation / Disbursement
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'destination' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'business_purpose' => 'required|string',
            'estimated_cost' => 'nullable|numeric|min:0',
            'per_diem_daily_rate' => 'nullable|numeric|min:0',
            'currency' => 'nullable|in:USD,SYP',
        ]);

        $days = (strtotime($validated['end_date']) - strtotime($validated['start_date'])) / (60 * 60 * 24) + 1;
        $perDiem = ($validated['per_diem_daily_rate'] ?? 0) * $days;
        $totalEstimated = ($validated['estimated_cost'] ?? 0) + $perDiem;

        $trip = TravelTrip::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'destination' => $validated['destination'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'business_purpose' => $validated['business_purpose'],
            'estimated_cost' => $totalEstimated,
            'actual_cost' => 0.00,
            'per_diem_daily_rate' => $validated['per_diem_daily_rate'] ?? 0.00,
            'currency' => $validated['currency'] ?? 'USD',
            'status' => 'submitted',
        ]);

        // Notify Direct Manager
        if ($user->direct_manager_id) {
            Notification::create([
                'user_id' => $user->direct_manager_id,
                'sender_id' => $user->id,
                'type' => 'travel_trip_request',
                'category' => 'approvals',
                'priority' => 'important',
                'title' => 'طلب مهمة سفر رسمية وسلفة نفقات',
                'message' => "طلب مهمة إلى {$validated['destination']} للموظف {$user->name} بتقدير تكلفة {$totalEstimated} {$trip->currency}",
                'requires_action' => true,
                'action_type' => 'approve_reject',
                'action_url' => '/travel',
                'action_status' => 'pending',
            ]);
        }

        return response()->json([
            'message' => 'تم رفع طلب مهمة السفر للاعتماد بنجاح.',
            'trip' => $trip,
        ], 201);
    }

    /**
     * Manager Approval (Level 1)
     */
    public function approveManager(Request $request, TravelTrip $trip): JsonResponse
    {
        $trip->update(['status' => 'manager_approved']);

        // Notify Finance
        $financeManagers = User::whereHas('role', function ($q) {
            $q->whereIn('slug', ['super-admin', 'finance-manager']);
        })->get();

        foreach ($financeManagers as $fMgr) {
            Notification::create([
                'user_id' => $fMgr->id,
                'sender_id' => $request->user()->id,
                'type' => 'travel_finance_approval',
                'category' => 'approvals',
                'priority' => 'important',
                'title' => 'اعتماد مهمة سفر من المدير المالي',
                'message' => "مهمة سفر {$trip->destination} بانتظار موافقة المدير المالي بعد اعتماد المدير المباشر.",
                'requires_action' => true,
                'action_type' => 'approve_reject',
                'action_url' => '/travel',
                'action_status' => 'pending',
            ]);
        }

        return response()->json(['message' => 'تم اعتماد مهمة السفر من المدير المباشر وتوجيهها للمدير المالي.']);
    }

    /**
     * Finance Approval & Disbursement (Level 2)
     */
    public function approveFinance(Request $request, TravelTrip $trip): JsonResponse
    {
        $trip->update(['status' => 'finance_approved']);

        Notification::create([
            'user_id' => $trip->user_id,
            'sender_id' => $request->user()->id,
            'type' => 'travel_disbursed',
            'category' => 'information',
            'priority' => 'important',
            'title' => 'تم اعتماد وصرف سلفة مهمة السفر',
            'message' => "تم اعتماد وصرف سلفة مهمة السفر إلى {$trip->destination}. يرجى تقديم التسوية فور العودة.",
            'requires_action' => false,
            'action_url' => '/travel',
        ]);

        return response()->json(['message' => 'تم اعتماد وصرف سلفة مهمة السفر من الإدارة المالية.']);
    }

    /**
     * Submit Expenses Settlement after Trip (تسوية فواتير ومصاريف مهمة العمل)
     */
    public function submitSettlement(Request $request, TravelTrip $trip): JsonResponse
    {
        $validated = $request->validate([
            'actual_cost' => 'required|numeric|min:0',
            'receipts_json' => 'nullable|array',
        ]);

        $trip->update([
            'actual_cost' => $validated['actual_cost'],
            'receipts_json' => $validated['receipts_json'] ?? [],
            'status' => 'completed',
        ]);

        return response()->json(['message' => 'تم تقديم تسوية مصاريف السفر وإغلاق المهمة بنجاح.', 'trip' => $trip]);
    }
}

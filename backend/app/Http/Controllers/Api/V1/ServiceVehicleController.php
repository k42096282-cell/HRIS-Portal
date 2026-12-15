<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ServiceVehicleRequest;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceVehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isLogistics = $user->isSuperAdmin() || $user->isHrAdmin() || $user->hasPermission('fleet.manage') || $user->hasPermission('assets.manage');

        $query = ServiceVehicleRequest::with(['user:id,name,employee_id,department,phone', 'assignedBy:id,name']);

        if (!$isLogistics) {
            $query->where('user_id', $user->id);
        } else {
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }
        }

        return response()->json($query->latest()->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'destination' => 'required|string',
            'departure_time' => 'required|date',
            'estimated_return_time' => 'required|date|after:departure_time',
            'business_purpose' => 'required|string',
            'passengers_count' => 'nullable|integer|min:1|max:20',
        ]);

        $requestNumber = 'SVR-' . date('Y') . '-' . str_pad((string)random_int(100, 9999), 4, '0', STR_PAD_LEFT);

        $record = ServiceVehicleRequest::create([
            'request_number' => $requestNumber,
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'destination' => $validated['destination'],
            'departure_time' => $validated['departure_time'],
            'estimated_return_time' => $validated['estimated_return_time'],
            'business_purpose' => $validated['business_purpose'],
            'passengers_count' => $validated['passengers_count'] ?? 1,
            'status' => 'pending_review',
        ]);

        // Find users with fleet/car management permissions
        $fleetManagers = User::whereHas('role', function ($q) {
            $q->whereIn('slug', ['super-admin', 'fleet-manager', 'operations-admin', 'hr-admin']);
        })->get();

        foreach ($fleetManagers as $manager) {
            Notification::create([
                'user_id' => $manager->id,
                'sender_id' => $user->id,
                'type' => 'vehicle_request',
                'category' => 'approvals',
                'priority' => 'important',
                'title' => 'طلب سيارة خدمة جديد',
                'message' => "قام الموظف {$user->name} بطلب سيارة خدمة إلى: {$validated['destination']} بتاريخ {$validated['departure_time']}",
                'requires_action' => true,
                'action_type' => 'approve_reject',
                'action_url' => '/vehicles',
                'action_status' => 'pending',
            ]);
        }

        return response()->json([
            'message' => 'تم رفع طلب سيارة الخدمة بنجاح، ووصل الإشعار للمسؤول المختص.',
            'request' => $record,
        ], 201);
    }

    public function assignVehicle(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $record = ServiceVehicleRequest::findOrFail($id);

        $validated = $request->validate([
            'vehicle_assigned' => 'required|string',
            'driver_assigned' => 'nullable|string',
            'admin_notes' => 'nullable|string',
        ]);

        $record->update([
            'status' => 'approved',
            'vehicle_assigned' => $validated['vehicle_assigned'],
            'driver_assigned' => $validated['driver_assigned'] ?? 'سائق مخصص للخدمة',
            'admin_notes' => $validated['admin_notes'] ?? null,
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        Notification::create([
            'user_id' => $record->user_id,
            'sender_id' => $user->id,
            'type' => 'vehicle_assigned',
            'category' => 'information',
            'priority' => 'important',
            'title' => 'تمت الموافقة وتخصيص سيارة الخدمة',
            'message' => "تم تخصيص السيارة ({$record->vehicle_assigned}) والسائق ({$record->driver_assigned}) لمهمتك إلى {$record->destination}",
            'requires_action' => false,
            'action_url' => '/vehicles',
        ]);

        return response()->json([
            'message' => 'تمت الموافقة وتعيين السيارة بنجاح.',
            'request' => $record,
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $record = ServiceVehicleRequest::findOrFail($id);
        $validated = $request->validate([
            'status' => 'required|in:pending_review,approved,dispatched,completed,rejected',
            'admin_notes' => 'nullable|string',
        ]);

        $record->update($validated);
        return response()->json(['message' => 'تم تحديث حالة طلب سيارة الخدمة.', 'request' => $record]);
    }
}

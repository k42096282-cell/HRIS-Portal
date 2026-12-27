<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Attendance\SyncAttendanceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\SyncAttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\BusDelayReport;
use App\Services\AttendanceDeductionService;
use App\Services\AuditLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(
        private AttendanceDeductionService $deductionService,
        private AuditLoggerService $auditLogger
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $isHrAdmin = $user->isSuperAdmin() || $user->isHrAdmin() || $user->hasPermission('attendance.manage');

        $query = Attendance::with(['user:id,name,employee_id,department,biometric_user_id']);

        if ($isHrAdmin && $request->filled('user_id') && $request->user_id !== 'all') {
            $query->where('user_id', $request->user_id);
        } elseif (!$isHrAdmin) {
            $query->where('user_id', $user->id);
        }

        if ($request->has('month')) {
            $query->where('date', 'like', $request->month . '%');
        }

        return AttendanceResource::collection($query->latest('date')->paginate(30));
    }

    /**
     * HR Admin manual log entry or override
     */
    public function storeOrUpdate(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && !$user->isHrAdmin() && !$user->hasPermission('attendance.manage')) {
            abort(403, 'غير مصرح لك بتسجيل أو تعديل حركات الدوام.');
        }

        $validated = $request->validate([
            'id' => 'nullable|exists:attendances,id',
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'clock_in' => 'nullable|string',
            'clock_out' => 'nullable|string',
            'status' => 'required|in:present,late,absent,half_day,on_leave',
            'delay_minutes' => 'nullable|integer|min:0',
            'work_hours' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $targetUser = \App\Models\User::findOrFail($validated['user_id']);

        $existing = Attendance::where('user_id', $targetUser->id)
            ->where('date', $validated['date'])
            ->first();

        $oldValues = $existing ? $existing->only(['clock_in', 'clock_out', 'status', 'delay_minutes', 'work_hours', 'notes']) : null;

        // Recalculate work hours & delay minutes from clock_in/clock_out when provided
        $workHours = $validated['work_hours'] ?? null;
        $delayMinutes = $validated['delay_minutes'] ?? null;
        if (!empty($validated['clock_in']) && !empty($validated['clock_out']) && $workHours === null) {
            try {
                $in = \Carbon\Carbon::parse($validated['date'] . ' ' . $validated['clock_in']);
                $out = \Carbon\Carbon::parse($validated['date'] . ' ' . $validated['clock_out']);
                if ($out->greaterThan($in)) {
                    $workHours = round($in->diffInMinutes($out) / 60, 2);
                }
            } catch (\Throwable $e) {
                // Keep fallback
            }
        }
        if (!empty($validated['clock_in']) && $delayMinutes === null) {
            try {
                $shiftStart = \Carbon\Carbon::parse($validated['date'] . ' 09:00:00');
                $in = \Carbon\Carbon::parse($validated['date'] . ' ' . $validated['clock_in']);
                $delayMinutes = $in->greaterThan($shiftStart) ? (int)$shiftStart->diffInMinutes($in) : 0;
            } catch (\Throwable $e) {
                $delayMinutes = 0;
            }
        }

        $attendance = Attendance::updateOrCreate(
            [
                'user_id' => $targetUser->id,
                'date' => $validated['date'],
            ],
            [
                'clock_in' => $validated['clock_in'] ?? null,
                'clock_out' => $validated['clock_out'] ?? null,
                'status' => $validated['status'],
                'delay_minutes' => $delayMinutes ?? 0,
                'work_hours' => $workHours ?? ($validated['status'] === 'present' ? 8.0 : 0.0),
                'notes' => $validated['notes'] ?? 'تعديل يدوي من الموارد البشرية',
            ]
        );

        $newValues = $attendance->only(['clock_in', 'clock_out', 'status', 'delay_minutes', 'work_hours', 'notes']);

        $this->auditLogger->log(
            eventType: 'ATTENDANCE_OVERRIDDEN',
            user: $user,
            details: "Manual attendance entry for {$targetUser->name} on {$validated['date']}.",
            auditableType: Attendance::class,
            auditableId: $attendance->id,
            oldValues: $oldValues,
            newValues: $newValues
        );

        return response()->json([
            'message' => 'تم حفظ وتحديث حركة الدوام بنجاح في سجل الموظف.',
            'attendance' => new AttendanceResource($attendance->load('user')),
        ]);
    }

    /**
     * HR Admin deletes an invalid attendance record
     */
    public function destroy(Request $request, Attendance $attendance): JsonResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && !$user->isHrAdmin() && !$user->hasPermission('attendance.manage')) {
            abort(403, 'غير مصرح لك بحذف حركات الدوام.');
        }

        $attendance->delete();

        $this->auditLogger->log(
            eventType: 'ATTENDANCE_DELETED',
            user: $user,
            details: "Attendance record #{$attendance->id} deleted by HR."
        );

        return response()->json([
            'message' => 'تم حذف حركة الدوام بنجاح.',
        ]);
    }

    public function sync(SyncAttendanceRequest $request, SyncAttendanceAction $action)
    {
        if (!$request->user()->isHrAdmin()) {
            abort(403, 'Unauthorized');
        }

        $action->execute($request->validated('records'), $request->user());

        return response()->json(['message' => 'Attendance synced successfully']);
    }

    public function summary(Request $request): JsonResponse
    {
        $month = $request->input('month', now()->format('Y-m'));
        $user = $request->user();

        $records = Attendance::where('user_id', $user->id)
            ->where('date', 'like', $month . '%')
            ->get();

        $graceUsed = $this->deductionService->getMonthlyGraceUsed($user->id, $month);
        $remainingGrace = max(0, AttendanceDeductionService::MONTHLY_GRACE_PERIOD_MINUTES - $graceUsed);

        return response()->json([
            'month' => $month,
            'total_present' => $records->where('status', 'present')->count(),
            'total_late' => $records->where('status', 'late')->count(),
            'total_absent' => $records->where('status', 'absent')->count(),
            'total_work_hours' => round($records->sum('work_hours'), 2),
            'total_overtime_hours' => round($records->sum('overtime_hours'), 2),
            'monthly_grace_total_minutes' => AttendanceDeductionService::MONTHLY_GRACE_PERIOD_MINUTES,
            'monthly_grace_used_minutes' => $graceUsed,
            'monthly_grace_remaining_minutes' => $remainingGrace,
            'total_delay_deduction_hours' => round($records->sum('delay_deduction_hours'), 2),
            'total_delay_deduction_amount' => round($records->sum('delay_deduction_amount'), 2),
            'is_managerial_shift' => (bool)$user->is_managerial_shift,
            'bus_route' => $user->bus_route,
        ]);
    }

    /**
     * Bus Delay Waiver Report submission:
     * Bus supervisor reports a transit delay -> waives late penalty for passengers on that route.
     */
    public function reportBusDelay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'route_name' => 'required|string',
            'delay_minutes' => 'required|integer|min:5',
            'reason' => 'required|string|max:500',
            'affected_user_ids' => 'nullable|array',
        ]);

        $report = BusDelayReport::create([
            'reported_by' => $request->user()->id,
            'date' => $validated['date'],
            'route_name' => $validated['route_name'],
            'delay_minutes' => $validated['delay_minutes'],
            'reason' => $validated['reason'],
            'affected_user_ids' => $validated['affected_user_ids'] ?? null,
            'status' => 'approved',
        ]);

        $waivedCount = $this->deductionService->applyBusDelayWaiver($report);

        $this->auditLogger->log(
            eventType: 'BUS_DELAY_WAIVED',
            user: $request->user(),
            details: "Bus delay on route '{$report->route_name}' waived late deductions for {$waivedCount} employees on {$report->date}."
        );

        return response()->json([
            'message' => "Bus delay registered successfully. Delay deductions waived for {$waivedCount} employees.",
            'report' => $report,
            'waived_count' => $waivedCount,
        ], 201);
    }
}

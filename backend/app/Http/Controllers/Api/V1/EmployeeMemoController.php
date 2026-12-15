<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EmployeeMemo;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class EmployeeMemoController extends Controller
{
    /**
     * List internal memos with filters
     */
    public function index(Request $request): JsonResponse
    {
        $currentUser = $request->user();
        $query = EmployeeMemo::with(['user:id,name,employee_id,avatar,department', 'issuer:id,name']);

        // Non-HR sees only their own memos
        if (!$currentUser->isSuperAdmin() && !$currentUser->hasPermission('employee_relations.manage') && !$currentUser->isHrAdmin()) {
            $query->where('user_id', $currentUser->id);
        } else {
            if ($request->filled('user_id')) {
                $query->where('user_id', $request->input('user_id'));
            }
            if ($request->filled('memo_type')) {
                $query->where('memo_type', $request->input('memo_type'));
            }
        }

        $memos = $query->latest('issue_date')->paginate(15);
        return response()->json($memos);
    }

    /**
     * Store new internal memo / notice
     */
    public function store(Request $request): JsonResponse
    {
        $currentUser = $request->user();
        if (!$currentUser->isSuperAdmin() && !$currentUser->hasPermission('employee_relations.manage') && !$currentUser->isHrAdmin()) {
            abort(403, 'غير مصرح لك بإصدار مذكرات إدارية.');
        }

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'memo_type' => 'required|string|in:attention_notice,warning,appreciation,directive,inquiry',
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'issue_date' => 'required|date',
            'severity' => 'required|string|in:info,low,medium,high,critical',
            'requires_acknowledgment' => 'boolean',
        ]);

        $refNo = 'MEMO-' . date('Y') . '-' . strtoupper(Str::random(6));

        $memo = EmployeeMemo::create([
            'reference_no' => $refNo,
            'user_id' => $validated['user_id'],
            'issued_by' => $currentUser->id,
            'memo_type' => $validated['memo_type'],
            'subject' => $validated['subject'],
            'content' => $validated['content'],
            'issue_date' => $validated['issue_date'],
            'severity' => $validated['severity'],
            'requires_acknowledgment' => $validated['requires_acknowledgment'] ?? true,
        ]);

        // Send Urgent Actionable Acknowledgment Card to Employee
        $targetUser = \App\Models\User::find($validated['user_id']);
        if ($targetUser) {
            app(\App\Services\NotificationService::class)->sendAcknowledgmentRequest(
                recipient: $targetUser,
                issuer: $currentUser,
                type: 'memo_acknowledgment',
                title: "مذكرة إدارية رسمية: {$validated['subject']}",
                message: "تم إصدار مذكرة رسمية ({$validated['memo_type']}) لك برقم مرجعي {$refNo}. يتطلب النظام إقرارك وتوقيعك الإلكتروني.",
                targetType: 'EmployeeMemo',
                targetId: $memo->id,
                metadata: [
                    'reference_no' => $refNo,
                    'memo_type' => $validated['memo_type'],
                    'severity' => $validated['severity'],
                    'issue_date' => $validated['issue_date'],
                ],
                actionUrl: '/employee-relations',
                priority: in_array($validated['severity'], ['high', 'critical']) ? 'urgent' : 'high'
            );
        }

        return response()->json([
            'message' => 'تم إصدار المذكرة الإدارية بنجاح وتوجيهها للموظف المعني.',
            'memo' => $memo->load(['user:id,name,employee_id', 'issuer:id,name']),
        ], 201);
    }

    /**
     * Acknowledge memo by employee
     */
    public function acknowledge(Request $request, EmployeeMemo $memo): JsonResponse
    {
        $currentUser = $request->user();
        if ($memo->user_id !== $currentUser->id) {
            abort(403, 'غير مصرح لك.');
        }

        $validated = $request->validate([
            'employee_response' => 'nullable|string|max:1000',
        ]);

        $memo->update([
            'acknowledged_at' => now(),
            'employee_response' => $validated['employee_response'] ?? null,
        ]);

        return response()->json([
            'message' => 'تم تسجيل استلام وتأكيد الاطلاع على المذكرة الإدارية بنجاح.',
            'memo' => $memo,
        ]);
    }
}

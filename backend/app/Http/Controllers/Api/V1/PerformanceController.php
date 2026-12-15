<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PerformanceEvaluation;
use App\Models\PerformanceTemplate;
use App\Models\Position;
use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\Leave;
use App\Models\Ticket;
use App\Models\Kudos;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PerformanceController extends Controller
{
    /**
     * List performance evaluations
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = PerformanceEvaluation::with([
            'user:id,name,employee_id,avatar,department,position_id',
            'user.position:id,title',
            'template:id,title,cycle_type,criteria_json',
            'directManager:id,name',
            'hrCalibrator:id,name',
        ]);

        if ($request->has('cycle_name')) {
            $query->where('cycle_name', $request->input('cycle_name'));
        }

        // Role filtering
        if ($user->isSuperAdmin() || $user->hasPermission('performance.manage') || $user->isHrAdmin()) {
            if ($request->filled('user_id')) {
                $query->where('user_id', $request->input('user_id'));
            }
        } elseif ($request->boolean('team_only')) {
            // Manager viewing team
            $query->where('direct_manager_id', $user->id);
        } else {
            // Employee self evaluations
            $query->where('user_id', $user->id);
        }

        $evaluations = $query->latest()->paginate(15);
        return response()->json($evaluations);
    }

    /**
     * Get or create evaluation cycle for employee
     */
    public function show(Request $request, PerformanceEvaluation $evaluation): JsonResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && !$user->isHrAdmin() && $evaluation->user_id !== $user->id && $evaluation->direct_manager_id !== $user->id) {
            abort(403);
        }

        $evaluation->load([
            'user.position',
            'template',
            'directManager',
            'hrCalibrator',
        ]);

        return response()->json($evaluation);
    }

    /**
     * Employee submits self-review
     */
    public function submitSelfReview(Request $request, PerformanceEvaluation $evaluation): JsonResponse
    {
        $user = $request->user();
        if ($evaluation->user_id !== $user->id) {
            abort(403, 'غير مصرح لك بتقديم هذا التقييم.');
        }

        if ($evaluation->status !== 'self_review' && $evaluation->status !== 'draft') {
            return response()->json(['message' => 'التقييم ليس في مرحلة التقييم الذاتي.'], 422);
        }

        $validated = $request->validate([
            'self_scores_json' => 'required|array',
            'self_comments' => 'nullable|string',
        ]);

        $evaluation->update([
            'self_scores_json' => $validated['self_scores_json'],
            'self_comments' => $validated['self_comments'] ?? null,
            'self_submitted_at' => now(),
            'status' => 'manager_review',
        ]);

        return response()->json([
            'message' => 'تم تقديم تقييمك الذاتي بنجاح وتمريره لمسؤولك المباشر للمناقشة والمراجعة.',
            'evaluation' => $evaluation,
        ]);
    }

    /**
     * Direct Manager submits calibrated review after meeting
     */
    public function submitManagerReview(Request $request, PerformanceEvaluation $evaluation): JsonResponse
    {
        $user = $request->user();
        $isManager = $evaluation->direct_manager_id === $user->id || $user->isSuperAdmin() || $user->isHrAdmin();
        if (!$isManager) {
            abort(403, 'المسؤول المباشر فقط مصرح له باعتماد هذه المرحلة.');
        }

        $validated = $request->validate([
            'manager_scores_json' => 'required|array',
            'manager_notes' => 'required|string',
        ]);

        // Run internal behavioral algorithm
        $algorithmData = $this->calculateBehavioralScore($evaluation->user_id);

        $evaluation->update([
            'manager_scores_json' => $validated['manager_scores_json'],
            'manager_notes' => $validated['manager_notes'],
            'manager_submitted_at' => now(),
            'algorithm_score' => $algorithmData['score'],
            'algorithm_breakdown_json' => $algorithmData['breakdown'],
            'status' => 'hr_calibration',
        ]);

        return response()->json([
            'message' => 'تم رفع مراجعة المدير المباشر وتوليد التحليل السلوكي الذكي، بانتظار اعتماد الموارد البشرية.',
            'evaluation' => $evaluation,
        ]);
    }

    /**
     * HR Admin final calibration and lock
     */
    public function calibrateFinal(Request $request, PerformanceEvaluation $evaluation): JsonResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && !$user->hasPermission('performance.manage') && !$user->isHrAdmin()) {
            abort(403, 'إدارة الموارد البشرية فقط مخولة بالاعتماد النهائي.');
        }

        $validated = $request->validate([
            'final_score' => 'required|numeric|min:1|max:5',
            'final_grade' => 'required|string',
            'hr_final_notes' => 'nullable|string',
        ]);

        $evaluation->update([
            'final_score' => $validated['final_score'],
            'final_grade' => $validated['final_grade'],
            'hr_final_notes' => $validated['hr_final_notes'] ?? null,
            'hr_calibrated_by' => $user->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return response()->json([
            'message' => 'تم اعتماد تقييم الأداء النهائي وإصدار بطاقة الأداء المعتمدة بنجاح.',
            'evaluation' => $evaluation,
        ]);
    }

    /**
     * Manage Performance Templates (Manual or from JD)
     */
    public function storeTemplate(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && !$user->hasPermission('performance.manage') && !$user->isHrAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'position_id' => 'nullable|exists:positions,id',
            'company_id' => 'nullable|exists:companies,id',
            'cycle_type' => 'required|string',
            'criteria_json' => 'required|array',
        ]);

        $template = PerformanceTemplate::create(array_merge($validated, ['created_by' => $user->id]));

        return response()->json([
            'message' => 'تم إنشاء نموذج معايير التقييم بنجاح.',
            'template' => $template,
        ], 201);
    }

    /**
     * Internal Algorithm to score employee behavioral and operational commitment
     */
    private function calculateBehavioralScore(int $userId): array
    {
        $last90Days = now()->subDays(90);

        // 1. Attendance & Punctuality
        $attendanceRecords = AttendanceRecord::where('user_id', $userId)
            ->where('date', '>=', $last90Days)
            ->get();

        $totalDays = $attendanceRecords->count();
        $lateDays = $attendanceRecords->where('delay_minutes', '>', 15)->count();
        $attendanceScore = $totalDays > 0 ? max(1.0, 5.0 - (($lateDays / $totalDays) * 4.0)) : 4.5;

        // 2. Kudos & Team Appreciation
        $kudosReceived = Kudos::where('receiver_id', $userId)->where('created_at', '>=', $last90Days)->count();
        $kudosScore = min(5.0, 3.5 + ($kudosReceived * 0.3));

        // 3. Overall Weighted Score
        $compositeScore = round(($attendanceScore * 0.6) + ($kudosScore * 0.4), 2);

        return [
            'score' => $compositeScore,
            'breakdown' => [
                'evaluated_days' => $totalDays,
                'punctuality_rate' => $totalDays > 0 ? round((($totalDays - $lateDays) / $totalDays) * 100, 1) . '%' : '100%',
                'attendance_score' => round($attendanceScore, 2),
                'kudos_received_count' => $kudosReceived,
                'team_recognition_score' => round($kudosScore, 2),
                'algorithm_summary' => "تحليل آلي للانضباط والتفاعل الإيجابي خلال 90 يوماً الماضية.",
            ],
        ];
    }
}

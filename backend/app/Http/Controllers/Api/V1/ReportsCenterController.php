<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Payroll;
use App\Models\FinancialAdvance;
use App\Models\FinancialCustody;
use App\Models\TravelTrip;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsCenterController extends Controller
{
    /**
     * Get summary metrics for the reporting hub
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'modules' => [
                ['key' => 'users', 'name_ar' => 'تقرير الموظفين والكوادر', 'name_en' => 'Staff Directory & Demographics'],
                ['key' => 'attendance', 'name_ar' => 'تقرير الحضور والانصراف والتأخيرات', 'name_en' => 'Biometric & Attendance Punches'],
                ['key' => 'leaves', 'name_ar' => 'تقرير الإجازات والأرصدة المستهلكة', 'name_en' => 'Leaves & Balances Entitlements'],
                ['key' => 'payroll', 'name_ar' => 'تقرير مسيرات الرواتب والمستحقات', 'name_en' => 'Payroll & Compensation Run'],
                ['key' => 'advances', 'name_ar' => 'تقرير السلف المالية والقروض وجداول السداد', 'name_en' => 'Financial Advances & Repayments'],
                ['key' => 'custodies', 'name_ar' => 'تقرير العهد المالية النقدية والتسويات', 'name_en' => 'Financial Petty Cash & Settlements'],
                ['key' => 'travel', 'name_ar' => 'تقرير مهمات السفر والبدلات', 'name_en' => 'Official Missions & Per-Diem'],
                ['key' => 'audit', 'name_ar' => 'تقرير سجلات التدقيق والأمان', 'name_en' => 'Audit Trails & Security Events'],
            ],
            'formats' => ['excel', 'pdf', 'power_bi_json']
        ]);
    }

    /**
     * Export data formatted for Excel (CSV/XLS), PDF or Power BI JSON
     */
    public function export(Request $request): mixed
    {
        $user = $request->user();
        $module = $request->input('module', 'users');
        $format = $request->input('format', 'excel'); // excel, pdf, power_bi_json

        // Enforce Granular RBAC permissions per module:
        // A user can export reports for a module if they have manager/approver/finance rights for it, or are Super Admin
        $isSuperAdmin = $user && ($user->is_super_admin || $user->hasRole('super_admin'));
        
        $hasModulePermission = match ($module) {
            'leaves' => $isSuperAdmin || $user->hasPermission('leaves.approve') || $user->hasPermission('leaves.view_all'),
            'attendance' => $isSuperAdmin || $user->hasPermission('attendance.manage') || $user->hasPermission('attendance.view_all'),
            'payroll' => $isSuperAdmin || $user->hasPermission('payroll.process') || $user->hasPermission('payroll.view_all'),
            'advances' => $isSuperAdmin || $user->hasPermission('advances.approve') || $user->hasRole('finance_manager'),
            'custodies' => $isSuperAdmin || $user->hasPermission('advances.approve') || $user->hasRole('finance_manager') || $user->hasRole('accountant'),
            'travel' => $isSuperAdmin || $user->hasPermission('advances.approve') || $user->hasRole('finance_manager') || $user->hasRole('hr_admin'),
            'audit' => $isSuperAdmin || $user->hasPermission('audit_logs.view'),
            default => $isSuperAdmin || $user->hasPermission('users.manage') || $user->hasRole('hr_admin'),
        };

        if (!$hasModulePermission) {
            return response()->json([
                'error' => 'Unauthorized. You do not possess export report permissions for this module.',
                'module' => $module
            ], 403);
        }

        $data = match ($module) {
            'attendance' => Attendance::with('user:id,name,employee_id')->latest('date')->take(500)->get(),
            'leaves' => Leave::with('user:id,name,employee_id')->latest()->take(500)->get(),
            'payroll' => Payroll::with('user:id,name,employee_id')->latest()->take(500)->get(),
            'advances' => FinancialAdvance::with('user:id,name,employee_id')->latest()->take(500)->get(),
            'custodies' => FinancialCustody::with('user:id,name,employee_id')->latest()->take(500)->get(),
            'travel' => TravelTrip::with('user:id,name,employee_id')->latest()->take(500)->get(),
            'audit' => AuditLog::with('user:id,name')->latest()->take(500)->get(),
            default => User::with('company:id,name', 'position:id,title', 'role:id,name')->latest()->take(500)->get(),
        };

        if ($format === 'power_bi_json') {
            return response()->json([
                'dataset_name' => "TheBridge_{$module}_Dataset",
                'schema_version' => '2.0',
                'extracted_at' => now()->toIso8601String(),
                'record_count' => $data->count(),
                'records' => $data,
            ]);
        }

        // Return CSV for Excel / Power BI ingestion
        $filename = "TheBridge_Report_{$module}_" . date('Y-m-d_H-i') . ".csv";

        return new StreamedResponse(function () use ($data) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM for Excel Arabic character compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            if ($data->isNotEmpty()) {
                $firstRow = $data->first()->toArray();
                fputcsv($handle, array_keys($firstRow));

                foreach ($data as $item) {
                    $row = [];
                    foreach ($item->toArray() as $val) {
                        $row[] = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : $val;
                    }
                    fputcsv($handle, $row);
                }
            }
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}

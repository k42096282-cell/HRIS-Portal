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
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return response()->json(['error' => 'التقارير غير متاحة لحساب السوبر أدمن مبدئياً.'], 403);
        }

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

        // Enforce Granular RBAC permissions per module
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }

        $isSuperAdmin = method_exists($user, 'isSuperAdmin') ? $user->isSuperAdmin() : false;
        if ($isSuperAdmin) {
            return response()->json([
                'error' => 'غير مصرح لحساب السوبر أدمن بالاطلاع على أو تنزيل التقارير مبدئياً.',
                'module' => $module
            ], 403);
        }
        $isHrAdmin = method_exists($user, 'isHrAdmin') ? $user->isHrAdmin() : false;

        $hasModulePermission = match ($module) {
            'leaves' => $isSuperAdmin || $isHrAdmin || $user->hasPermission('leaves.approve') || $user->hasPermission('leaves.view_all'),
            'attendance' => $isSuperAdmin || $isHrAdmin || $user->hasPermission('attendance.manage') || $user->hasPermission('attendance.view_all'),
            'payroll' => $isSuperAdmin || $isHrAdmin || $user->hasPermission('payroll.process') || $user->hasPermission('payroll.view_all'),
            'advances' => $isSuperAdmin || $isHrAdmin || $user->hasPermission('advances.approve'),
            'custodies' => $isSuperAdmin || $isHrAdmin || $user->hasPermission('advances.approve') || $user->hasPermission('finance.custody_manage'),
            'travel' => $isSuperAdmin || $isHrAdmin || $user->hasPermission('advances.approve'),
            'audit' => $isSuperAdmin || $user->hasPermission('audit_logs.view'),
            default => $isSuperAdmin || $isHrAdmin || $user->hasPermission('users.manage'),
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

        if ($format === 'pdf') {
            $title = strtoupper($module) . ' REPORT';
            $rowsHtml = '';
            $headersHtml = '';
            if ($data->isNotEmpty()) {
                $keys = array_keys($data->first()->toArray());
                foreach ($keys as $k) {
                    $headersHtml .= '<th>' . htmlspecialchars((string)$k) . '</th>';
                }
                foreach ($data as $item) {
                    $rowsHtml .= '<tr>';
                    foreach ($item->toArray() as $val) {
                        $cell = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : (string)$val;
                        $rowsHtml .= '<td>' . htmlspecialchars($cell) . '</td>';
                    }
                    $rowsHtml .= '</tr>';
                }
            }
            $html = "<!DOCTYPE html><html lang='ar' dir='rtl'><head><meta charset='utf-8'><title>{$title}</title><style>body{font-family:Arial,sans-serif;padding:20px;font-size:11px}h1{color:#365895;margin-bottom:4px}table{width:100%;border-collapse:collapse;margin-top:12px}th,td{border:1px solid #cbd5e1;padding:6px;text-align:right;word-break:break-word}th{background:#f1f5f9;color:#0f172a}@media print{.no-print{display:none}}</style></head><body><button class='no-print' onclick='window.print()' style='margin-bottom:10px;padding:6px 14px;background:#365895;color:#fff;border:none;border-radius:6px;cursor:pointer'>Print / Save as PDF</button><h1>The Bridge Holding Co. — {$title}</h1><p>Generated: " . now()->format('Y-m-d H:i') . " | Records: {$data->count()}</p><table><thead><tr>{$headersHtml}</tr></thead><tbody>{$rowsHtml}</tbody></table></body></html>";
            return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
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

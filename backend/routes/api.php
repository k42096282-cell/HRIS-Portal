<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\JobDescriptionController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\LeaveController;
use App\Http\Controllers\Api\V1\FinancialAdvanceController;
use App\Http\Controllers\Api\V1\PayrollController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\OvertimeController;
use App\Http\Controllers\Api\V1\ResignationController;
use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AtsWebhookController;
use App\Http\Controllers\Api\V1\AtsCandidateController;
use App\Http\Controllers\Api\V1\UserManagementController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\PositionController;
use App\Http\Controllers\Api\V1\OrgChartController;
use App\Http\Controllers\Api\V1\JobTitleRegistryController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\DocumentRequestController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\TravelTripController;
use App\Http\Controllers\SkillsLmsController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\EhsInsuranceController;
use App\Http\Controllers\KudosController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AiKnowledgeAdminController;
use App\Http\Controllers\ExecutiveAnalyticsController;
use App\Http\Controllers\RoleRbacController;
use App\Http\Controllers\Api\V1\IntegrationController;
use App\Http\Controllers\Api\V1\BiometricWebhookController;
use App\Http\Controllers\Api\V1\BiometricDeviceController;
use App\Http\Controllers\Api\V1\SessionManagementController;

use App\Http\Controllers\Api\V1\EmployeeDossierController;
use App\Http\Controllers\Api\V1\EmployeeMemoController;
use App\Http\Controllers\Api\V1\PerformanceController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\FinancialCustodyController;
use App\Http\Controllers\Api\V1\ServiceVehicleController;
use App\Http\Controllers\Api\V1\ReportsCenterController;

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - V1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public webhooks
    Route::post('webhooks/ats/candidate', [AtsWebhookController::class, 'receiveCandidate']);
    Route::post('integrations/biometric/sync', [BiometricWebhookController::class, 'sync']);

    // Public API
    Route::get('documents/verify/{token}', [DocumentRequestController::class, 'verify']);

    // Public Authentication Endpoints (Rate Limited)
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
        Route::post('forgot-password', [PasswordResetController::class, 'forgotPassword'])->middleware('throttle:password-reset');
        Route::post('reset-password-otp', [PasswordResetController::class, 'resetPasswordOtp'])->middleware('throttle:password-reset');
        Route::post('request-admin-reset', [PasswordResetController::class, 'requestAdminReset'])->middleware('throttle:password-reset');
    });

    // Isolated Super Admin Gate Endpoint (Rate Limited)
    Route::post('sys-ctrl-99x/auth', [AuthController::class, 'superAdminLogin'])->middleware('throttle:login');

    // Authenticated Endpoints (Sanctum Protected)
    Route::middleware('auth:sanctum')->group(function () {

        // Session & Auth
        Route::prefix('auth')->group(function () {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
        });

        // User Management (Admin)
        Route::prefix('users')->group(function () {
            Route::get('/', [UserManagementController::class, 'index']);
            Route::post('/', [UserManagementController::class, 'store'])->middleware('permission:users.manage');
            Route::get('{user}', [UserManagementController::class, 'show']);
            Route::put('{user}', [UserManagementController::class, 'update'])->middleware('permission:users.manage');
            Route::delete('{user}', [UserManagementController::class, 'destroy'])->middleware('permission:users.manage');
            Route::post('{user}/reset-password', [UserManagementController::class, 'resetPassword'])->middleware('permission:users.manage');
        });

        // Company & Structure
        Route::get('companies', [CompanyController::class, 'index']);
        Route::post('companies', [CompanyController::class, 'store'])->middleware('permission:rbac.manage');
        Route::put('companies/{company}', [CompanyController::class, 'update'])->middleware('permission:rbac.manage');
        Route::delete('companies/{company}', [CompanyController::class, 'destroy'])->middleware('permission:rbac.manage');
        Route::get('departments', [DepartmentController::class, 'index']);
        Route::get('positions', [PositionController::class, 'index']);
        Route::get('positions/{id}', [PositionController::class, 'show']);
        Route::post('positions', [PositionController::class, 'store'])->middleware('permission:rbac.manage,org_chart.manage,users.manage');
        Route::put('positions/{position}', [PositionController::class, 'update'])->middleware('permission:rbac.manage,org_chart.manage,users.manage');
        Route::delete('positions/{position}', [PositionController::class, 'destroy'])->middleware('permission:rbac.manage,org_chart.manage,users.manage');
        Route::post('positions/{id}/attach-file', [PositionController::class, 'attachFile'])->middleware('permission:rbac.manage,org_chart.manage,users.manage');
        Route::get('positions/{id}/download-jd', [PositionController::class, 'downloadJd']);

        Route::get('org-chart', [OrgChartController::class, 'index']);
        Route::post('org-chart/upload', [OrgChartController::class, 'upload'])->middleware('permission:rbac.manage,org_chart.manage');
        Route::post('org-chart/save', [OrgChartController::class, 'saveChart'])->middleware('permission:rbac.manage,org_chart.manage');
        Route::post('org-chart/reset-layout', [OrgChartController::class, 'resetLayout'])->middleware('permission:rbac.manage,org_chart.manage');

        // Job Titles Registry & Taxonomy Engine (Super Admin)
        Route::post('job-titles-registry/import-csv', [JobTitleRegistryController::class, 'importCsv'])->middleware('permission:rbac.manage,org_chart.manage,users.manage');
        Route::get('job-titles-registry-cascade', [JobTitleRegistryController::class, 'cascade']);
        Route::apiResource('job-titles-registry', JobTitleRegistryController::class);

        // User Profile Self-Service (Protected locked fields policy)
        Route::prefix('profile')->group(function () {
            Route::get('/', [ProfileController::class, 'show']);
            Route::put('/', [ProfileController::class, 'update']);
            Route::patch('/', [ProfileController::class, 'update']);
        });

        // Job Descriptions (Strict isolated position access)
        Route::prefix('job-descriptions')->group(function () {
            Route::get('my', [JobDescriptionController::class, 'myJobDescription']);
            Route::get('my/download', [JobDescriptionController::class, 'downloadMyJd']);
            Route::get('by-position/{positionId}', [JobDescriptionController::class, 'showByPosition']);
            Route::get('{id}', [JobDescriptionController::class, 'show']);
            Route::post('/', [JobDescriptionController::class, 'storeOrUpdate']);
        });

        Route::prefix('leaves')->group(function () {
            Route::get('/', [LeaveController::class, 'index']);
            Route::get('balances', [LeaveController::class, 'balances']);
            Route::get('entitlement', [LeaveController::class, 'entitlement']);
            Route::post('/', [LeaveController::class, 'store']);
            Route::patch('{leave}/approve', [LeaveController::class, 'approve'])->middleware('permission:leaves.approve');
        });

        Route::prefix('advances')->group(function () {
            Route::get('/', [FinancialAdvanceController::class, 'index']);
            Route::post('/', [FinancialAdvanceController::class, 'store']);
            Route::patch('{advance}/manager-approve', [FinancialAdvanceController::class, 'managerApprove']);
            Route::patch('{advance}/dept-manager-approve', [FinancialAdvanceController::class, 'deptManagerApprove']);
            Route::patch('{advance}/cfo-approve', [FinancialAdvanceController::class, 'cfoApprove']);
            Route::patch('{advance}/ceo-approve', [FinancialAdvanceController::class, 'ceoApprove']);
            Route::post('{advance}/issue-voucher', [FinancialAdvanceController::class, 'hrIssueVoucher'])->middleware('permission:advances.approve');
        });

        // 1. Financial Custodies (العهد المالية والتسويات وإعادة التمويل)
        Route::prefix('custodies')->group(function () {
            Route::get('/', [FinancialCustodyController::class, 'index']);
            Route::post('/', [FinancialCustodyController::class, 'store']);
            Route::post('{custody}/operations', [FinancialCustodyController::class, 'submitOperation']);
            Route::patch('{id}/approve-manager', [FinancialCustodyController::class, 'approveManager']);
            Route::patch('{id}/approve-finance-manager', [FinancialCustodyController::class, 'approveFinanceManager']);
            Route::post('{id}/disburse', [FinancialCustodyController::class, 'disburse']);
            Route::post('{id}/close', [FinancialCustodyController::class, 'close']);
        });

        // 2. Service Vehicle Requests (طلب سيارة خدمة)
        Route::prefix('service-vehicles')->group(function () {
            Route::get('/', [ServiceVehicleController::class, 'index']);
            Route::post('/', [ServiceVehicleController::class, 'store']);
            Route::patch('{id}/assign', [ServiceVehicleController::class, 'assignVehicle']);
            Route::patch('{id}/status', [ServiceVehicleController::class, 'updateStatus']);
        });

        // 3. Reports Center & Multi-format Exports (مركز التقارير والتصدير)
        Route::prefix('reports')->group(function () {
            Route::get('/', [ReportsCenterController::class, 'index']);
            Route::get('export', [ReportsCenterController::class, 'export']);
        });

        // Notifications Center & Action Cards
        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::patch('{notification}/read', [NotificationController::class, 'markAsRead']);
            Route::post('read-all', [NotificationController::class, 'markAllAsRead']);
            Route::post('{notification}/respond', [NotificationController::class, 'respondToAction']);
        });

        // Employee Dossier & 360 Profile (Documents & Health)
        Route::prefix('employees/{user}/dossier')->group(function () {
            Route::get('/', [EmployeeDossierController::class, 'show']);
            Route::post('documents', [EmployeeDossierController::class, 'uploadDocument']);
            Route::delete('documents/{document}', [EmployeeDossierController::class, 'deleteDocument']);
            Route::post('medical-record', [EmployeeDossierController::class, 'updateMedicalRecord']);
            Route::put('medical', [EmployeeDossierController::class, 'updateMedicalRecord']);
        });

        // Employee Relations (Memos & Notices)
        Route::prefix('employee-relations/memos')->group(function () {
            Route::get('/', [EmployeeMemoController::class, 'index']);
            Route::post('/', [EmployeeMemoController::class, 'store']);
            Route::post('{memo}/acknowledge', [EmployeeMemoController::class, 'acknowledge']);
        });

        // Performance Management System
        Route::prefix('performance')->group(function () {
            Route::get('evaluations', [PerformanceController::class, 'index']);
            Route::get('evaluations/{evaluation}', [PerformanceController::class, 'show']);
            Route::post('evaluations/{evaluation}/self-review', [PerformanceController::class, 'submitSelfReview']);
            Route::post('evaluations/{evaluation}/manager-review', [PerformanceController::class, 'submitManagerReview']);
            Route::post('evaluations/{evaluation}/calibrate', [PerformanceController::class, 'calibrateFinal']);
            Route::post('templates', [PerformanceController::class, 'storeTemplate']);
        });

        Route::prefix('payroll')->group(function () {
            Route::get('/', [PayrollController::class, 'index']);
            Route::post('run', [PayrollController::class, 'run'])->middleware('permission:payroll.process|payroll.run');
            Route::get('{payroll}', [PayrollController::class, 'show']);
        });

        Route::prefix('attendance')->group(function () {
            Route::get('/', [AttendanceController::class, 'index']);
            Route::post('/', [AttendanceController::class, 'storeOrUpdate'])->middleware('permission:attendance.manage');
            Route::delete('{attendance}', [AttendanceController::class, 'destroy'])->middleware('permission:attendance.manage');
            Route::post('sync', [AttendanceController::class, 'sync'])->middleware('permission:attendance.manage');
            Route::get('summary', [AttendanceController::class, 'summary']);
            Route::post('bus-delay', [AttendanceController::class, 'reportBusDelay']);
        });

        Route::prefix('overtime')->group(function () {
            Route::get('/', [OvertimeController::class, 'index']);
            Route::post('/', [OvertimeController::class, 'store']);
            Route::post('{overtime}/approve', [OvertimeController::class, 'approve']);
            Route::get('subordinates', [OvertimeController::class, 'subordinates']);
        });

        Route::prefix('resignations')->group(function () {
            Route::get('/', [ResignationController::class, 'index']);
            Route::post('/', [ResignationController::class, 'store']);
            Route::get('{resignation}', [ResignationController::class, 'show']);
            Route::post('{resignation}/confirm-assets', [ResignationController::class, 'confirmAssetReturn']);
            Route::patch('{resignation}/clearance', [ResignationController::class, 'updateClearance']);
            Route::get('eosg/{user}', [ResignationController::class, 'calculateEosg']);
        });

        Route::prefix('announcements')->group(function () {
            Route::get('/', [AnnouncementController::class, 'index']);
            Route::post('/', [AnnouncementController::class, 'store'])->middleware('permission:announcements.manage|announcements.publish');
            Route::post('{announcement}', [AnnouncementController::class, 'update'])->middleware('permission:announcements.manage|announcements.publish');
            Route::delete('{announcement}', [AnnouncementController::class, 'destroy'])->middleware('permission:announcements.manage|announcements.publish');
            Route::get('{announcement}', [AnnouncementController::class, 'show']);
            Route::post('{announcement}/acknowledge', [AnnouncementController::class, 'acknowledge']);
        });

        Route::prefix('ats')->group(function () {
            Route::get('candidates', [AtsCandidateController::class, 'index'])->middleware('permission:ats.manage|ats.view_all');
            Route::post('candidates/{candidate}/convert', [AtsCandidateController::class, 'convert'])->middleware('permission:ats.manage|ats.convert');
        });

        // Phase 4 Module Routes
        Route::prefix('assets')->group(function () {
            Route::get('/', [AssetController::class, 'index']);
            Route::post('/', [AssetController::class, 'store']);
            Route::patch('{asset}', [AssetController::class, 'update']);
            Route::post('{asset}/assign', [AssetController::class, 'assign'])->middleware('permission:assets.manage|assets.assign');
        });

        Route::prefix('documents')->group(function () {
            Route::get('/', [DocumentRequestController::class, 'index']);
            Route::post('/', [DocumentRequestController::class, 'store']);
            Route::patch('{documentRequest}/approve', [DocumentRequestController::class, 'approve'])->middleware('permission:documents.approve');
        });

        Route::prefix('audit-logs')->group(function () {
            Route::get('/', [AuditLogController::class, 'index'])->middleware('permission:audit_logs.view');
        });

        Route::prefix('travel')->group(function () {
            Route::get('/', [TravelTripController::class, 'index']);
            Route::post('/', [TravelTripController::class, 'store']);
            Route::patch('{trip}/approve-manager', [TravelTripController::class, 'approveManager']);
            Route::patch('{trip}/approve-finance', [TravelTripController::class, 'approveFinance']);
            Route::post('{trip}/settle', [TravelTripController::class, 'submitSettlement']);
        });

        Route::prefix('skills')->group(function () {
            Route::get('user', [SkillsLmsController::class, 'userSkills']);
            Route::get('gap', [SkillsLmsController::class, 'skillGap']);
        });

        Route::prefix('tickets')->group(function () {
            Route::get('/', [TicketController::class, 'index']);
            Route::post('/', [TicketController::class, 'store']);
            Route::get('{ticket}', [TicketController::class, 'show']);
            Route::post('{ticket}/reply', [TicketController::class, 'reply']);
            Route::patch('{ticket}/close', [TicketController::class, 'close']);
        });

        Route::prefix('ehs')->group(function () {
            Route::get('insurance', [EhsInsuranceController::class, 'insuranceCards']);
            Route::get('incidents', [EhsInsuranceController::class, 'incidents']);
            Route::post('incidents', [EhsInsuranceController::class, 'logIncident']);
        });

        Route::prefix('kudos')->group(function () {
            Route::get('/', [KudosController::class, 'index']);
            Route::post('/', [KudosController::class, 'store']);
            Route::delete('{kudo}', [KudosController::class, 'destroy']);
            Route::delete('comments/{comment}', [KudosController::class, 'destroyComment']);
            Route::post('{kudo}/like', [KudosController::class, 'toggleLike']);
            Route::post('{kudo}/comment', [KudosController::class, 'addComment']);
            Route::post('redeem', [KudosController::class, 'redeem']);
            Route::get('leaderboard', [KudosController::class, 'leaderboard']);
            // Super Admin Controls
            Route::get('admin/settings', [KudosController::class, 'getAdminSettings'])->middleware('permission:rbac.manage');
            Route::post('admin/settings', [KudosController::class, 'updateAdminSettings'])->middleware('permission:rbac.manage');
            Route::post('admin/convert-engagement', [KudosController::class, 'convertMonthlyEngagement'])->middleware('permission:rbac.manage');
            Route::get('admin/overview', [KudosController::class, 'adminOverview'])->middleware('permission:rbac.manage');
            Route::patch('admin/users/{user}/points', [KudosController::class, 'updateUserPoints'])->middleware('permission:rbac.manage');
            Route::patch('admin/posts/{kudo}', [KudosController::class, 'updatePost'])->middleware('permission:rbac.manage');
        });

        Route::prefix('ai')->group(function () {
            Route::post('policy-assistant', [AiAssistantController::class, 'query']);
            Route::post('policy-assistant/stream', [AiAssistantController::class, 'stream']);

            // Super Admin Knowledge Management
            Route::prefix('admin')->middleware('super_admin')->group(function () {
                Route::get('knowledge', [AiKnowledgeAdminController::class, 'index']);
                Route::post('knowledge', [AiKnowledgeAdminController::class, 'store']);
                Route::put('knowledge/{doc}', [AiKnowledgeAdminController::class, 'update']);
                Route::delete('knowledge/{doc}', [AiKnowledgeAdminController::class, 'destroy']);
                Route::get('conversations', [AiKnowledgeAdminController::class, 'conversations']);
            });
        });

        // Super Admin Biometric Devices Whitelist (ZKTeco ADMS Serial Numbers)
        Route::prefix('admin/biometric-devices')->middleware('super_admin')->group(function () {
            Route::get('/', [BiometricDeviceController::class, 'index']);
            Route::post('/', [BiometricDeviceController::class, 'store']);
            Route::patch('{biometricDevice}', [BiometricDeviceController::class, 'update']);
            Route::delete('{biometricDevice}', [BiometricDeviceController::class, 'destroy']);
        });

        Route::prefix('analytics')->group(function () {
            Route::get('executive', [ExecutiveAnalyticsController::class, 'dashboard'])->middleware('permission:analytics.view');
        });

        // Super Admin Strict Tier Routes (Guarded by super_admin & permission:rbac.manage)
        Route::prefix('rbac')->middleware('super_admin')->group(function () {
            Route::get('roles', [RoleRbacController::class, 'index']);
            Route::put('roles/{role}/permissions', [RoleRbacController::class, 'updatePermissions']);
        });

        // Active Session Management (Super Admin Exclusive)
        Route::prefix('admin/sessions')->middleware('super_admin')->group(function () {
            Route::get('/', [SessionManagementController::class, 'index']);
            Route::post('{id}/revoke', [SessionManagementController::class, 'revoke']);
            Route::post('revoke-all/{userId}', [SessionManagementController::class, 'revokeAllForUser']);
        });

        // Integrations Hub (Super Admin Exclusive)
        Route::prefix('integrations')->middleware('super_admin')->group(function () {
            Route::get('/', [IntegrationController::class, 'index']);
            Route::post('/', [IntegrationController::class, 'store']);
            Route::put('{provider}', [IntegrationController::class, 'update']);
            Route::delete('{provider}', [IntegrationController::class, 'destroy']);
            Route::post('test', [IntegrationController::class, 'testConnection']);
            Route::post('discover-lan', [IntegrationController::class, 'discoverLan']);
            Route::post('generate-key', [IntegrationController::class, 'generateKey']);
        });

    });
});

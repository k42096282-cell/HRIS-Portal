<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Department;
use App\Models\JobDescription;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Universal Base Permissions granted to EVERY active employee account by default.
     */
    public const UNIVERSAL_EMPLOYEE_PERMISSIONS = [
        'profile.view_self',
        'profile.update_self',
        'attendance.view_self',
        'attendance.clock',
        'leaves.apply',
        'leaves.view_self',
        'advances.apply',
        'advances.view_self',
        'resignations.file',
        'kudos.send',
        'kudos.view',
        'assets.view_self',
        'announcements.view',
        'tickets.create',
        'tickets.view_self',
        'documents.request',
        'job_descriptions.view_self',
        'payroll.view_self_payslips',
    ];

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Companies: Parent & Subsidiaries
        $parentCompany = Company::firstOrCreate(
            ['name' => 'The Bridge Holding Co.'],
            [
                'parent_id' => null,
                'status' => 'active',
            ]
        );

        $logisticsCompany = Company::firstOrCreate(
            ['name' => 'The Bridge Logistics & Transportation'],
            [
                'parent_id' => $parentCompany->id,
                'status' => 'active',
            ]
        );

        $consultingCompany = Company::firstOrCreate(
            ['name' => 'The Bridge Consulting & Advisory'],
            [
                'parent_id' => $parentCompany->id,
                'status' => 'active',
            ]
        );

        // 2. Roles with dynamic permissions_json
        $superAdminRole = Role::updateOrCreate(
            ['slug' => 'super-admin'],
            [
                'name' => 'Super Administrator',
                'permissions_json' => [
                    '*', // Full root access across all 20 modules
                ],
            ]
        );

        $employeeRole = Role::updateOrCreate(
            ['slug' => 'employee'],
            [
                'name' => 'Employee',
                'permissions_json' => self::UNIVERSAL_EMPLOYEE_PERMISSIONS,
            ]
        );

        // Remove legacy standalone hr-admin role (only super-admin and employee exist)
        Role::where('slug', 'hr-admin')->delete();

        // 3. Departments
        $deptExecutive = Department::firstOrCreate(
            ['company_id' => $parentCompany->id, 'name' => 'Executive Office']
        );

        $deptHR = Department::firstOrCreate(
            ['company_id' => $parentCompany->id, 'name' => 'Human Resources & OD']
        );

        $deptLogistics = Department::firstOrCreate(
            ['company_id' => $logisticsCompany->id, 'name' => 'Fleet & Logistics Operations']
        );

        // 4. Positions & Reporting Line Hierarchy
        $posCeo = Position::firstOrCreate(
            ['department_id' => $deptExecutive->id, 'title' => 'Chief Executive Officer (CEO)'],
            ['reports_to_position_id' => null]
        );

        $posHrDirector = Position::firstOrCreate(
            ['department_id' => $deptHR->id, 'title' => 'Director of Talent Management & OD'],
            ['reports_to_position_id' => $posCeo->id]
        );

        $posHrSpecialist = Position::firstOrCreate(
            ['department_id' => $deptHR->id, 'title' => 'Talent Management & OD Specialist'],
            ['reports_to_position_id' => $posHrDirector->id]
        );

        $posFleetManager = Position::firstOrCreate(
            ['department_id' => $deptLogistics->id, 'title' => 'Logistics & Fleet Operations Manager'],
            ['reports_to_position_id' => $posCeo->id]
        );

        $posFleetCoordinator = Position::firstOrCreate(
            ['department_id' => $deptLogistics->id, 'title' => 'Fleet Dispatch Coordinator'],
            ['reports_to_position_id' => $posFleetManager->id]
        );

        // 5. Job Descriptions
        JobDescription::updateOrCreate(
            ['position_id' => $posHrSpecialist->id],
            [
                'content_markdown' => "### Role Purpose\nLead talent development, workforce organizational design, and employee engagement.\n\n### Core Mission\nPartner across business units to optimize operational headcount and oversee Saudi labor law compliance.",
                'key_responsibilities' => [
                    'Manage onboarding and continuous employee performance reviews.',
                    'Maintain and govern corporate Job Descriptions across Parent and Subsidiaries.',
                    'Analyze workforce metrics and HR analytics.',
                ],
                'required_skills' => [
                    'Organizational Design (OD)',
                    'HR Analytics & Reporting',
                    'Bilingual Communication (Arabic / English)',
                ],
            ]
        );

        JobDescription::updateOrCreate(
            ['position_id' => $posFleetCoordinator->id],
            [
                'content_markdown' => "### Role Purpose\nEnsure timely dispatch, GPS tracking, and safety compliance across fleet vehicles.\n\n### Core Mission\nCoordinate transit runs between distribution hubs and customer drop locations.",
                'key_responsibilities' => [
                    'Monitor vehicle telematics and daily driver trip rosters.',
                    'Log preventive maintenance and custody transfers.',
                    'Report transit delays and logistics incidents.',
                ],
                'required_skills' => [
                    'Fleet Dispatching',
                    'GPS Logistics Software',
                    'Supply Chain Scheduling',
                ],
            ]
        );

        // 6. Master Super Admin Account Credentials (Official Root Command Center)
        User::updateOrCreate(
            ['employee_id' => 'TBH-0001'],
            [
                'name' => 'Master Super Admin',
                'email' => 'super@thebridgeco.com',
                'password' => Hash::make('TheBridgeCo.1122'),
                'company_id' => $parentCompany->id,
                'position_id' => $posHrDirector->id,
                'role_id' => $superAdminRole->id,
                'individual_permissions_json' => ['*'],
                'phone' => '+966500000001',
                'address' => 'Riyadh, Kingdom of Saudi Arabia',
                'currency' => 'USD',
                'emergency_contact' => [
                    'name' => 'Corporate Emergency Desk',
                    'relationship' => 'Company Desk',
                    'phone' => '+966110000000',
                ],
                'avatar' => null,
                'basic_salary' => 25000.00,
                'hire_date' => '2023-01-01',
                'status' => 'active',
            ]
        );

        // 7. Demo Accounts: Employee with delegated HR permissions & Regular Employee
        User::updateOrCreate(
            ['employee_id' => 'TBH-0100'],
            [
                'name' => 'Sarah Al-Ghamdi',
                'email' => 'sarah.hr@thebridgeholding.com',
                'password' => Hash::make('Secret123!'),
                'company_id' => $parentCompany->id,
                'position_id' => $posHrSpecialist->id,
                'role_id' => $employeeRole->id,
                'individual_permissions_json' => array_values(array_unique(array_merge(self::UNIVERSAL_EMPLOYEE_PERMISSIONS, [
                    'hr.manage',
                    'org_chart.view',
                    'org_chart.manage',
                    'job_descriptions.view_all',
                    'job_descriptions.manage',
                    'users.manage',
                    'leaves.view_all',
                    'leaves.create',
                    'leaves.approve',
                    'leaves.delete',
                    'advances.view_all',
                    'advances.create',
                    'advances.approve',
                    'advances.delete',
                    'payroll.view_all',
                    'payroll.process',
                    'payroll.run',
                    'payroll.edit',
                    'payroll.delete',
                    'attendance.view_all',
                    'attendance.manage',
                    'performance.view_all',
                    'announcements.manage',
                    'announcements.publish',
                    'announcements.edit',
                    'announcements.delete',
                    'ats.manage',
                    'ats.view_all',
                    'ats.create',
                    'ats.edit',
                    'ats.convert',
                    'ats.delete',
                    'assets.manage',
                    'assets.view_all',
                    'assets.assign',
                    'assets.delete',
                    'documents.view_all',
                    'documents.approve',
                    'documents.delete',
                    'analytics.view',
                    'tickets.manage',
                    'tickets.reply',
                    'tickets.resolve',
                ]))),
                'phone' => '+966500000002',
                'address' => 'Riyadh, Kingdom of Saudi Arabia',
                'currency' => 'USD',
                'emergency_contact' => [
                    'name' => 'Fahad Al-Ghamdi',
                    'relationship' => 'Brother',
                    'phone' => '+966550000002',
                ],
                'avatar' => null,
                'basic_salary' => 14000.00,
                'hire_date' => '2024-03-15',
                'status' => 'active',
            ]
        );

        User::updateOrCreate(
            ['employee_id' => 'TBL-0205'],
            [
                'name' => 'Tariq Mansoor',
                'email' => 'tariq.logistics@thebridgeholding.com',
                'password' => Hash::make('Secret123!'),
                'company_id' => $logisticsCompany->id,
                'position_id' => $posFleetCoordinator->id,
                'role_id' => $employeeRole->id,
                'phone' => '+966500000003',
                'address' => 'Dammam, Kingdom of Saudi Arabia',
                'currency' => 'SYP',
                'emergency_contact' => [
                    'name' => 'Mona Mansoor',
                    'relationship' => 'Spouse',
                    'phone' => '+966550000003',
                ],
                'avatar' => null,
                'basic_salary' => 8500000.00,
                'hire_date' => '2025-06-01',
                'status' => 'active',
            ]
        );
    }
}

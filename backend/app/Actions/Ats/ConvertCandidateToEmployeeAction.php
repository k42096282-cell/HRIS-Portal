<?php

namespace App\Actions\Ats;

use App\Models\AtsCandidate;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ConvertCandidateToEmployeeAction
{
    public function __construct(private AuditLoggerService $auditLogger)
    {
    }

    public function execute(AtsCandidate $candidate, User $admin, array $data): array
    {
        $tempPassword = Str::random(12);

        $user = User::create([
            'company_id' => $data['company_id'],
            'position_id' => $data['position_id'],
            'role_id' => $data['role_id'],
            'employee_id' => $data['employee_id'],
            'name' => $candidate->full_name,
            'email' => $candidate->email,
            'phone' => $candidate->phone,
            'password' => Hash::make($tempPassword),
            'basic_salary' => $data['basic_salary'],
            'hire_date' => $data['hire_date'],
            'status' => 'active',
        ]);

        $candidate->update([
            'status' => 'converted',
            'converted_user_id' => $user->id,
            'converted_at' => now(),
        ]);

        $this->auditLogger->log(
            eventType: 'ATS_CANDIDATE_CONVERTED',
            user: $admin,
            auditableType: User::class,
            auditableId: $user->id,
            details: "Converted candidate #{$candidate->id} ({$candidate->full_name}) to employee #{$user->employee_id}"
        );

        return [
            'user' => $user,
            'temporary_password' => $tempPassword
        ];
    }
}

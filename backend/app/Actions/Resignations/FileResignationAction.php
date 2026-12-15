<?php

namespace App\Actions\Resignations;

use App\Models\Resignation;
use App\Models\User;
use App\Services\AuditLoggerService;

class FileResignationAction
{
    public function __construct(private AuditLoggerService $auditLogger)
    {
    }

    public function execute(User $user, array $data): Resignation
    {
        $resignation = Resignation::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'notice_date' => now()->toDateString(),
            'requested_last_working_day' => $data['requested_last_working_day'],
            'reason' => $data['reason'],
            'clearance_checklist_json' => [
                'it' => false,
                'finance' => false,
                'hr' => false,
                'assets' => false,
                'operations' => false
            ],
            'status' => 'pending',
        ]);

        $this->auditLogger->log($user, 'RESIGNATION_FILED', "Filed resignation request #{$resignation->id}");

        return $resignation;
    }
}

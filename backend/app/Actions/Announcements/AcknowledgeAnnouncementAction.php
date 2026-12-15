<?php

namespace App\Actions\Announcements;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\User;
use App\Services\AuditLoggerService;

class AcknowledgeAnnouncementAction
{
    public function __construct(private AuditLoggerService $auditLogger)
    {
    }

    public function execute(Announcement $announcement, User $user, ?string $ipAddress = null): AnnouncementRead
    {
        $read = AnnouncementRead::firstOrCreate([
            'announcement_id' => $announcement->id,
            'user_id' => $user->id,
        ], [
            'read_at' => now(),
            'ip_address' => $ipAddress,
        ]);

        $this->auditLogger->log($user, 'ANNOUNCEMENT_ACKNOWLEDGED', "Acknowledged announcement #{$announcement->id}");

        return $read;
    }
}

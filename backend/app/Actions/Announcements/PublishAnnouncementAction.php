<?php

namespace App\Actions\Announcements;

use App\Models\Announcement;
use App\Models\User;
use App\Services\AuditLoggerService;

class PublishAnnouncementAction
{
    public function __construct(private AuditLoggerService $auditLogger)
    {
    }

    public function execute(User $admin, array $data): Announcement
    {
        $announcement = Announcement::create([
            'company_id' => $data['company_id'] ?? null,
            'created_by' => $admin->id,
            'title' => $data['title'],
            'content' => $data['content'],
            'priority' => $data['priority'] ?? 'normal',
            'requires_acknowledgement' => $data['requires_acknowledgement'] ?? false,
            'published_at' => now(),
        ]);

        $this->auditLogger->log($admin, 'ANNOUNCEMENT_PUBLISHED', "Published announcement #{$announcement->id}");

        return $announcement;
    }
}

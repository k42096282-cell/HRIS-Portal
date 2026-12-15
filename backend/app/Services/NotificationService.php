<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    /**
     * Dispatch an actionable notification (Approval Card for Direct Manager or HR)
     */
    public function sendApprovalRequest(
        User $recipient,
        User $applicant,
        string $type,
        string $title,
        string $message,
        string $targetType,
        int $targetId,
        array $metadata = [],
        ?string $actionUrl = null,
        string $priority = 'high'
    ): Notification {
        return Notification::create([
            'user_id' => $recipient->id,
            'sender_id' => $applicant->id,
            'type' => $type,
            'category' => 'approval',
            'priority' => $priority,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'requires_action' => true,
            'action_type' => 'approve_reject',
            'target_type' => $targetType,
            'target_id' => $targetId,
            'action_status' => 'pending',
            'metadata' => $metadata,
        ]);
    }

    /**
     * Dispatch an actionable acknowledgment card (e.g. Employee Memos & Disciplinary Notices)
     */
    public function sendAcknowledgmentRequest(
        User $recipient,
        User $issuer,
        string $type,
        string $title,
        string $message,
        string $targetType,
        int $targetId,
        array $metadata = [],
        ?string $actionUrl = null,
        string $priority = 'urgent'
    ): Notification {
        return Notification::create([
            'user_id' => $recipient->id,
            'sender_id' => $issuer->id,
            'type' => $type,
            'category' => 'compliance',
            'priority' => $priority,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'requires_action' => true,
            'action_type' => 'acknowledge',
            'target_type' => $targetType,
            'target_id' => $targetId,
            'action_status' => 'pending',
            'metadata' => $metadata,
        ]);
    }

    /**
     * Dispatch an informative or celebratory notice
     */
    public function sendNotice(
        User $recipient,
        string $title,
        string $message,
        string $type = 'general',
        ?int $senderId = null,
        ?string $actionUrl = null,
        array $metadata = [],
        string $category = 'informational',
        string $priority = 'normal'
    ): Notification {
        return Notification::create([
            'user_id' => $recipient->id,
            'sender_id' => $senderId,
            'type' => $type,
            'category' => $category,
            'priority' => $priority,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'requires_action' => false,
            'action_type' => 'view',
            'metadata' => $metadata,
        ]);
    }
}

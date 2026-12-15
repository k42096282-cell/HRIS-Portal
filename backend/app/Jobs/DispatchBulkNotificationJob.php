<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DispatchBulkNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public array $userIds,
        public string $type,
        public string $title,
        public string $message,
        public ?string $actionUrl = null,
        public string $priority = 'normal',
        public ?int $senderId = null,
        public ?string $category = 'announcement'
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $batch = [];
        $now = now();

        foreach ($this->userIds as $userId) {
            $batch[] = [
                'user_id' => $userId,
                'sender_id' => $this->senderId,
                'type' => $this->type,
                'title' => $this->title,
                'message' => $this->message,
                'category' => $this->category,
                'priority' => $this->priority,
                'action_url' => $this->actionUrl,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            // Insert in chunks of 200 for maximum memory efficiency
            if (count($batch) >= 200) {
                Notification::insert($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            Notification::insert($batch);
        }
    }
}

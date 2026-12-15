<?php
namespace App\Actions\Kudos;
use App\Models\Kudos;
class SendKudosAction {
    public function execute(array $data, int $senderId) {
        $data["sender_id"] = $senderId;
        return Kudos::create($data);
    }
}
<?php
namespace App\Actions\Travel;
use App\Models\TravelTrip;
class SubmitTripAction {
    public function execute(array $data, int $userId) {
        $data["user_id"] = $userId;
        $data["status"] = "pending";
        return TravelTrip::create($data);
    }
}
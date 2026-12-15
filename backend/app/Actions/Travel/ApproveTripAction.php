<?php
namespace App\Actions\Travel;
use App\Models\TravelTrip;
class ApproveTripAction {
    public function execute(TravelTrip $trip) {
        $trip->update(["status" => "approved"]);
        return $trip;
    }
}
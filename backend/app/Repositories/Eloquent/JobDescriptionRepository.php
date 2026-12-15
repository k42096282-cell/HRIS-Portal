<?php

namespace App\Repositories\Eloquent;

use App\Models\JobDescription;
use App\Repositories\Contracts\JobDescriptionRepositoryInterface;

class JobDescriptionRepository implements JobDescriptionRepositoryInterface
{
    public function findByPositionId(int $positionId): ?JobDescription
    {
        return JobDescription::with('position.department.company')->where('position_id', $positionId)->first();
    }

    public function findById(int $id): ?JobDescription
    {
        return JobDescription::with('position.department.company')->find($id);
    }

    public function createOrUpdate(int $positionId, array $data): JobDescription
    {
        return JobDescription::updateOrCreate(
            ['position_id' => $positionId],
            $data
        );
    }
}

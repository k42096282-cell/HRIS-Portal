<?php

namespace App\Repositories\Contracts;

use App\Models\JobDescription;

interface JobDescriptionRepositoryInterface
{
    public function findByPositionId(int $positionId): ?JobDescription;

    public function findById(int $id): ?JobDescription;

    public function createOrUpdate(int $positionId, array $data): JobDescription;
}

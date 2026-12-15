<?php

namespace App\Actions\JobDescription;

use App\Models\JobDescription;
use App\Repositories\Contracts\JobDescriptionRepositoryInterface;
use App\Services\AuditLoggerService;

class SaveJobDescriptionAction
{
    public function __construct(
        protected JobDescriptionRepositoryInterface $jobDescriptionRepository,
        protected AuditLoggerService $auditLogger
    ) {}

    public function execute(int $positionId, array $data): JobDescription
    {
        $existing = $this->jobDescriptionRepository->findByPositionId($positionId);
        $oldValues = $existing ? $existing->toArray() : null;

        $jd = $this->jobDescriptionRepository->createOrUpdate($positionId, $data);

        $this->auditLogger->log(
            eventType: 'JOB_DESCRIPTION_MUTATED',
            auditableType: JobDescription::class,
            auditableId: $jd->id,
            oldValues: $oldValues,
            newValues: $jd->toArray(),
            details: "Job description for position ID {$positionId} was created/updated."
        );

        return $jd;
    }
}

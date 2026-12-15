<?php

namespace App\Repositories\Contracts;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface AuditLogRepositoryInterface
{
    public function log(array $data): AuditLog;

    public function getRecent(int $perPage = 25): LengthAwarePaginator;

    public function getForUser(int $userId): Collection;
}

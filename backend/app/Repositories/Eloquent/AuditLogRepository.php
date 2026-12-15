<?php

namespace App\Repositories\Eloquent;

use App\Models\AuditLog;
use App\Repositories\Contracts\AuditLogRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class AuditLogRepository implements AuditLogRepositoryInterface
{
    public function log(array $data): AuditLog
    {
        return AuditLog::create($data);
    }

    public function getRecent(int $perPage = 25): LengthAwarePaginator
    {
        return AuditLog::with('user')->latest()->paginate($perPage);
    }

    public function getForUser(int $userId): Collection
    {
        return AuditLog::where('user_id', $userId)->latest()->get();
    }
}

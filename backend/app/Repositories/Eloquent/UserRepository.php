<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class UserRepository implements UserRepositoryInterface
{
    public function findById(int $id): ?User
    {
        return User::with(['company', 'position.department', 'role'])->find($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::with(['company', 'position.department', 'role'])->where('email', $email)->first();
    }

    public function findByEmployeeId(string $employeeId): ?User
    {
        return User::with(['company', 'position.department', 'role'])->where('employee_id', $employeeId)->first();
    }

    public function findByUsername(string $username): ?User
    {
        return User::with(['company', 'position.department', 'role'])->where('username', $username)->first();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return User::with(['company', 'position.department', 'role'])->paginate($perPage);
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);
        return $user->fresh(['company', 'position.department', 'role']);
    }
}

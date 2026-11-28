<?php

namespace App\Repositories\Users;

use App\Interfaces\Users\UserApprovalInterface;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class UserApprovalRepository implements UserApprovalInterface
{
    public function paginateByStatus(string $status, int $perPage = 15): LengthAwarePaginator
    {
        return User::query()
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->with('roles')
            ->latest()
            ->paginate($perPage);
    }

    public function approve(User $user): void
    {
        $user->update([
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);
    }

    public function reject(User $user, ?string $reason): void
    {
        $user->update([
            'status' => User::STATUS_REJECTED,
            'rejection_reason' => $reason,
        ]);
    }

    public function deactivate(User $user): void
    {
        $user->update(['status' => User::STATUS_INACTIVE]);
    }

    public function activate(User $user): void
    {
        $user->update([
            'status' => User::STATUS_APPROVED,
            'approved_at' => $user->approved_at ?? now(),
        ]);
    }

    public function bulkApprove(array $ids): int
    {
        return User::whereIn('id', $ids)
            ->where('status', User::STATUS_PENDING)
            ->update(['status' => User::STATUS_APPROVED, 'approved_at' => now()]);
    }

    public function bulkReject(array $ids): int
    {
        return User::whereIn('id', $ids)
            ->where('status', User::STATUS_PENDING)
            ->update(['status' => User::STATUS_REJECTED]);
    }
}

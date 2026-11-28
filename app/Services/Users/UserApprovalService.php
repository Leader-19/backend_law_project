<?php

namespace App\Services\Users;

use App\Interfaces\Users\UserApprovalInterface;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class UserApprovalService
{
    public function __construct(private readonly UserApprovalInterface $repository) {}

    public function paginate(string $status): LengthAwarePaginator
    {
        return $this->repository->paginateByStatus($status);
    }

    public function approve(User $user): void
    {
        $this->ensureStatus($user, User::STATUS_PENDING, 'Only pending users can be approved.');
        $this->repository->approve($user);
    }

    public function reject(User $user, ?string $reason): void
    {
        $this->ensureStatus($user, User::STATUS_PENDING, 'Only pending users can be rejected.');
        $this->repository->reject($user, $reason);
    }

    public function deactivate(User $user): void
    {
        $this->ensureStatus($user, User::STATUS_APPROVED, 'Only approved users can be deactivated.');
        $this->repository->deactivate($user);
    }

    public function activate(User $user): void
    {
        $this->ensureStatus($user, User::STATUS_INACTIVE, 'Only inactive users can be activated.');
        $this->repository->activate($user);
    }

    public function bulkApprove(array $ids): int
    {
        return $this->repository->bulkApprove($ids);
    }

    public function bulkReject(array $ids): int
    {
        return $this->repository->bulkReject($ids);
    }

    private function ensureStatus(User $user, string $expected, string $message): void
    {
        abort_unless($user->status === $expected, 422, $message);
    }
}

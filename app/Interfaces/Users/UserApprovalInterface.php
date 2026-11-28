<?php

namespace App\Interfaces\Users;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserApprovalInterface
{
    public function paginateByStatus(string $status, int $perPage = 15): LengthAwarePaginator;

    public function approve(User $user): void;

    public function reject(User $user, ?string $reason): void;

    public function deactivate(User $user): void;

    public function activate(User $user): void;

    public function bulkApprove(array $ids): int;

    public function bulkReject(array $ids): int;
}

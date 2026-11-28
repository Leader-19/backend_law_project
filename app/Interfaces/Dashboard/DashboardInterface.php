<?php

namespace App\Interfaces\Dashboard;

use App\Models\User;

interface DashboardInterface
{
    public function data(User $user, bool $admin, string $activitySearch, int $activityLimit): array;
    public function activeSubscription(User $user): mixed;
    public function apiData(?User $user): array;
}

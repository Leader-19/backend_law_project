<?php

namespace App\Services\CategoryManagement;

use App\Interfaces\CategoryManagement\CategoryManagementInterface;
use App\Models\User;

class CategoryManagementService
{
    public function __construct(private readonly CategoryManagementInterface $repository) {}

    public function index(User $user, array $filters): array
    {
        return $this->repository->index($user, $filters);
    }
}

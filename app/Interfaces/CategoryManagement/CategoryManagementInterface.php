<?php

namespace App\Interfaces\CategoryManagement;

use App\Models\User;

interface CategoryManagementInterface
{
    public function index(User $user, array $filters): array;
}

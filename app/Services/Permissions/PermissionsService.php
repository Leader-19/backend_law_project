<?php

namespace App\Services\Permissions;

use App\Interfaces\Permissions\PermissionsInterface;

class PermissionsService
{
    public function __construct(private readonly PermissionsInterface $repository) {}

    public function paginate(string $search, int $perPage)
    {
        return $this->repository->paginate($search, $perPage);
    }
}

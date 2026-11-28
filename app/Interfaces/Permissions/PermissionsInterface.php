<?php

namespace App\Interfaces\Permissions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PermissionsInterface
{
    public function paginate(string $search, int $perPage): LengthAwarePaginator;
}

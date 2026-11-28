<?php

namespace App\Interfaces\Certificates;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CertificatesInterface
{
    public function paginateForUser(User $user): LengthAwarePaginator;
    public function findByNumber(string $number): ?Certificate;
    public function managementData(string $search): array;
    public function load(Certificate $certificate, array $relations): Certificate;
    public function regenerate(Certificate $certificate): void;
    public function delete(Certificate $certificate): void;
    public function savePdfPath(Certificate $certificate, string $path): void;
}

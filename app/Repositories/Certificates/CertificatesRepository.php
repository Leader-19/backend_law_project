<?php

namespace App\Repositories\Certificates;

use App\Interfaces\Certificates\CertificatesInterface;
use App\Models\Certificate;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CertificatesRepository implements CertificatesInterface
{
    public function paginateForUser(User $user): LengthAwarePaginator { return $user->certificates()->with(['quiz:id,title,category_id', 'quiz.category:id,title'])->latest()->paginate(12); }
    public function findByNumber(string $number): ?Certificate { return Certificate::where('certificate_number', $number)->with(['user:id,name,email', 'quiz:id,title,category_id', 'quiz.category:id,title'])->first(); }
    public function managementData(string $search): array
    {
        $certificates = Certificate::with(['user:id,name,email', 'quiz:id,title,category_id', 'quiz.category:id,title'])
            ->when($search !== '', fn ($q) => $q->where(fn ($nested) => $nested->where('certificate_number', 'like', "%{$search}%")->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%"))->orWhereHas('quiz', fn ($quiz) => $quiz->where('title', 'like', "%{$search}%"))))
            ->latest()->paginate(15)->withQueryString();
        $stats = Certificate::selectRaw('COUNT(*) as total, SUM(CASE WHEN MONTH(created_at) = ? AND YEAR(created_at) = ? THEN 1 ELSE 0 END) as this_month', [now()->month, now()->year])->first();
        return ['certificates' => $certificates, 'stats' => ['total' => (int) ($stats->total ?? 0), 'this_month' => (int) ($stats->this_month ?? 0)]];
    }
    public function load(Certificate $certificate, array $relations): Certificate { return $certificate->load($relations); }
    public function regenerate(Certificate $certificate): void { $certificate->update(['certificate_number' => Certificate::generateCertificateNumber(), 'pdf_path' => null]); }
    public function delete(Certificate $certificate): void { $certificate->delete(); }
    public function savePdfPath(Certificate $certificate, string $path): void { $certificate->update(['pdf_path' => $path]); }
}

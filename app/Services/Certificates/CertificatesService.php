<?php

namespace App\Services\Certificates;

use App\Interfaces\Certificates\CertificatesInterface;
use App\Models\Certificate;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\PDF;

class CertificatesService
{
    public function __construct(private readonly CertificatesInterface $repository) {}
    public function paginateForUser(User $user) { return $this->repository->paginateForUser($user); }
    public function findByNumber(string $number): ?Certificate { return $this->repository->findByNumber($number); }
    public function managementData(string $search): array { return $this->repository->managementData($search); }
    public function load(Certificate $certificate, array $relations): Certificate { return $this->repository->load($certificate, $relations); }
    public function regenerate(Certificate $certificate): void
    {
        if ($certificate->pdf_path && Storage::disk('public')->exists($certificate->pdf_path)) { Storage::disk('public')->delete($certificate->pdf_path); }
        $this->repository->regenerate($certificate);
    }
    public function delete(Certificate $certificate): void
    {
        if ($certificate->pdf_path && Storage::disk('public')->exists($certificate->pdf_path)) { Storage::disk('public')->delete($certificate->pdf_path); }
        $this->repository->delete($certificate);
    }
    public function pdfExists(Certificate $certificate): bool { return (bool) ($certificate->pdf_path && Storage::disk('public')->exists($certificate->pdf_path)); }
    public function pdfPath(Certificate $certificate): ?string { return $certificate->pdf_path ? Storage::disk('public')->path($certificate->pdf_path) : null; }
    public function storePdf(Certificate $certificate, string $path, string $contents): void
    {
        if (! Storage::disk('public')->exists($path)) { Storage::disk('public')->put($path, $contents); }
        $this->repository->savePdfPath($certificate, $path);
    }

    public function generatePdf(Certificate $certificate): string
    {
        $certificate = $this->repository->load($certificate, ['quiz.category', 'user']);
        $pdf = $this->renderPdf($certificate);

        $path = 'certificates/'.$certificate->certificate_number.'.pdf';
        Storage::disk('public')->put($path, $pdf->output());
        if (! $certificate->pdf_path) $this->repository->savePdfPath($certificate, $path);

        return $path;
    }

    public function prepareDownload(Certificate $certificate): PDF
    {
        $certificate = $this->repository->load($certificate, ['quiz.category', 'user']);
        $pdf = $this->renderPdf($certificate);
        $path = 'certificates/'.$certificate->certificate_number.'.pdf';
        if (! $certificate->pdf_path) $this->storePdf($certificate, $path, $pdf->output());
        return $pdf;
    }

    private function renderPdf(Certificate $certificate): PDF
    {
        $pdf = app(PDF::class);
        $pdf->loadView('certificates.certificate', [
            'userName' => $certificate->user->name,
            'quizTitle' => $certificate->quiz->title,
            'categoryName' => $certificate->quiz->category->title ?? 'N/A',
            'score' => $certificate->score,
            'certificateNumber' => $certificate->certificate_number,
            'issuedDate' => $certificate->created_at->format('F d, Y'),
        ]);
        return $pdf;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Services\Certificates\CertificatesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CertificateController extends Controller
{
    public function __construct(private readonly CertificatesService $certificates) {}

    public function index(Request $request): InertiaResponse
    {
        $certificates = $this->certificates->paginateForUser($request->user());

        return Inertia::render('Certificates/Index', [
            'certificates' => $certificates,
        ]);
    }

    public function show(Request $request, Certificate $certificate): InertiaResponse
    {
        abort_unless($certificate->user_id === $request->user()->id, 403);

        $certificate = $this->certificates->load($certificate, [
            'quiz:id,title,category_id',
            'quiz.category:id,title',
            'user:id,name,email',
        ]);

        return Inertia::render('Certificates/Show', [
            'certificate' => $certificate,
            'pdfUrl' => $certificate->pdf_path
                ? asset('storage/'.$certificate->pdf_path)
                : null,
        ]);
    }

    public function download(Request $request, Certificate $certificate): Response
    {
        abort_unless($certificate->user_id === $request->user()->id, 403);

        $certificate = $this->certificates->load($certificate, ['quiz.category', 'user']);

        // Serve existing PDF if available
        if ($this->certificates->pdfExists($certificate)) {
            return response()->file(
                $this->certificates->pdfPath($certificate),
                [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="certificate-'.$certificate->certificate_number.'.pdf"',
                ]
            );
        }

        return $this->generatePdf($certificate);
    }

    public function generatePdf(Certificate $certificate): Response
    {
        return $this->certificates->prepareDownload($certificate)
            ->download('certificate-'.$certificate->certificate_number.'.pdf');
    }

    public function verify(Request $request, string $certificateNumber): JsonResponse
    {
        $certificate = $this->certificates->findByNumber($certificateNumber);

        if (! $certificate) {
            return response()->json([
                'valid' => false,
                'message' => 'Certificate not found.',
            ], 404);
        }

        return response()->json([
            'valid' => true,
            'certificate' => [
                'number' => $certificate->certificate_number,
                'user_name' => $certificate->user->name,
                'quiz_title' => $certificate->quiz->title,
                'category' => $certificate->quiz->category->title ?? null,
                'score' => $certificate->score,
                'issued_at' => $certificate->created_at->format('Y-m-d'),
            ],
        ]);
    }
}

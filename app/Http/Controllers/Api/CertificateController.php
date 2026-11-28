<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Services\Certificates\CertificatesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function __construct(private readonly CertificatesService $certificates) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $certificates = $this->certificates->paginateForUser($user);

        return response()->json([
            'status' => 'success',
            'data' => $certificates->items(),
            'pagination' => [
                'current_page' => $certificates->currentPage(),
                'last_page' => $certificates->lastPage(),
                'per_page' => $certificates->perPage(),
                'total' => $certificates->total(),
            ],
        ]);
    }

    public function show(Request $request, Certificate $certificate): JsonResponse
    {
        $user = $request->user();

        // Users can only view their own certificates
        abort_unless($certificate->user_id === $user->id, 403);

        $this->certificates->load($certificate, ['quiz.category', 'user']);

        return response()->json([
            'status' => 'success',
            'certificate' => $certificate,
            'pdf_url' => $certificate->pdf_path ? asset('storage/'.$certificate->pdf_path) : null,
        ]);
    }

    public function download(Request $request, Certificate $certificate): JsonResponse
    {
        $user = $request->user();

        // Users can only download their own certificates
        abort_unless($certificate->user_id === $user->id, 403);

        $filename = $this->certificates->generatePdf($certificate);

        return response()->json([
            'status' => 'success',
            'download_url' => asset('storage/'.$filename),
        ]);
    }
}

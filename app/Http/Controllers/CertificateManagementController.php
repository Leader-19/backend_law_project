<?php

namespace App\Http\Controllers;

use App\Http\Requests\Certificates\CertificateManagementIndexRequest;
use App\Models\Certificate;
use App\Services\Certificates\CertificatesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CertificateManagementController extends Controller
{
    public function __construct(private readonly CertificatesService $certificatesService) {}

    public function index(CertificateManagementIndexRequest $request): Response
    {
        $search = trim((string) $request->validated('search', ''));
        $data = $this->certificatesService->managementData($search);

        return Inertia::render('Certificates/Admin/Index', [
            'certificates' => $data['certificates'],
            'search' => $search,
            'stats' => $data['stats'],
        ]);
    }

    public function show(Certificate $certificate): Response
    {
        $certificate = $this->certificatesService->load($certificate, [
            'user:id,name,email',
            'quiz:id,title,category_id',
            'quiz.category:id,title',
            'attempt',
        ]);

        return Inertia::render('Certificates/Admin/Show', [
            'certificate' => $certificate,
        ]);
    }

    public function regenerate(Certificate $certificate): RedirectResponse
    {
        $this->certificatesService->regenerate($certificate);

        return back()->with(
            'success',
            'Certificate regenerated with new number: '.$certificate->certificate_number
        );
    }

    public function destroy(Certificate $certificate): RedirectResponse
    {
        $this->certificatesService->delete($certificate);

        return back()->with('success', 'Certificate deleted.');
    }
}

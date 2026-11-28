<?php

namespace App\Http\Controllers;

use App\Http\Requests\Backups\DownloadBackupRequest;
use App\Models\Category;
use App\Services\Backups\BackupsService;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function __construct(private readonly BackupsService $backups) {}

    public function index()
    {
        $this->authorize('viewAny', Category::class);

        return Inertia::render('Backup/BackupIndex', [
            'categories' => $this->backups->categories(),
        ]);
    }

    public function download(DownloadBackupRequest $request): StreamedResponse
    {
        $this->authorize('viewAny', Category::class);
        $validated = $request->validated();

        return $this->backups->download(
            $validated['category_ids'],
            $request->boolean('include_database'),
        );
    }
}
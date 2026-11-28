<?php

namespace App\Services\Documents;

use App\Interfaces\Documents\ApiDocumentsInterface;
use App\Models\Document;
use App\Models\User;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionService;
use App\Support\CategoryCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Writer\HTML;
use Smalot\PdfParser\Parser;

class ApiDocumentsService
{
    public function __construct(
        private readonly ApiDocumentsInterface $repository,
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function publicCategoryIds(): array { return $this->repository->publicCategoryIds(); }

    public function subscriptionPlanFor(User $user): ?SubscriptionPlan
    {
        return $this->repository->activePlan($user) ?? $this->subscriptions->currentPlanFor($user);
    }

    public function categoryTree(?array $viewableIds, bool $isAdmin, int $limit, string $cacheKey): array
    {
        $key = 'v'.CategoryCache::version().'.'.$cacheKey;
        return Cache::remember($key, now()->addMinutes(5), fn () => $this->buildTree(
            $this->repository->categoriesWithDocuments($viewableIds, $isAdmin, $limit)
        ));
    }

    public function categoriesTree(?array $viewableIds, bool $isAdmin, int $limit): array
    {
        return $this->buildTree($this->repository->categoriesWithDocuments($viewableIds, $isAdmin, $limit));
    }

    public function content(Document $document): string
    {
        return Cache::remember('document.content.'.$document->id, now()->addHours(6), fn () => $this->extractContent($document));
    }

    public function source(Document $document): ?array
    {
        if ($document->doc_upload && Storage::disk('s3')->exists($document->doc_upload)) {
            return ['disk' => 's3', 'path' => $document->doc_upload];
        }
        foreach ([storage_path('app/private/'.$document->doc_upload), storage_path('app/public/'.$document->doc_upload)] as $path) {
            if ($document->doc_upload && file_exists($path)) return ['disk' => 'local', 'path' => $path];
        }
        return null;
    }

    public function fileResponse(array $source)
    {
        return $source['disk'] === 's3'
            ? Storage::disk('s3')->response($source['path'])
            : response()->file($source['path']);
    }

    private function buildTree($categories, $parentId = null): array
    {
        return $categories->filter(fn ($category) => $parentId === null
                ? ($category->parent_id === null || ! $categories->contains('id', $category->parent_id))
                : $category->parent_id === $parentId)
            ->values()->map(fn ($category) => [
                'id' => $category->id,
                'title' => $category->title,
                'description' => $category->description,
                'parent_id' => $category->parent_id,
                'access_type' => $category->access_type,
                'documents_count' => $category->documents_count,
                'documents' => $category->documents->map(fn ($document) => [
                    'id' => $document->uuid,
                    'doc_name' => $document->doc_name,
                    'doc_title' => $document->doc_title,
                    'description' => $document->description,
                    'doc_upload' => $document->doc_upload,
                    'image' => $document->image,
                ])->values(),
                'subcategories' => $this->buildTree($categories, $category->id),
            ])->all();
    }

    private function extractContent(Document $document): string
    {
        $source = $this->source($document);
        $extension = strtolower(pathinfo((string) $document->doc_upload, PATHINFO_EXTENSION));
        if (! $source) return 'File not found.';

        $tempPath = null;
        try {
            if ($source['disk'] === 's3') {
                $tempPath = tempnam(sys_get_temp_dir(), 'doc');
                file_put_contents($tempPath, Storage::disk('s3')->get($source['path']));
                $path = $tempPath;
            } else {
                $path = $source['path'];
            }

            if ($extension === 'docx') {
                $writer = new HTML(IOFactory::load($path));
                $htmlPath = tempnam(sys_get_temp_dir(), 'docx').'.html';
                try {
                    $writer->save($htmlPath, 'HTML');
                    return (string) file_get_contents($htmlPath);
                } finally {
                    @unlink($htmlPath);
                }
            }
            if ($extension === 'pdf') return (new Parser)->parseFile($path)->getText();
            if (in_array($extension, ['xlsx', 'xls'], true)) {
                $content = '';
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
                foreach ($spreadsheet->getAllSheets() as $sheet) {
                    foreach ($sheet->getRowIterator() as $row) {
                        $cells = [];
                        foreach ($row->getCellIterator() as $cell) $cells[] = $cell->getValue();
                        $content .= implode(' ', $cells)."\n";
                    }
                }
                return $content;
            }
            return '';
        } catch (\Exception $exception) {
            return 'Could not extract file content: '.$exception->getMessage();
        } finally {
            if ($tempPath && file_exists($tempPath)) @unlink($tempPath);
        }
    }
}

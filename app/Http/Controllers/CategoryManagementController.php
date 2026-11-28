<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryManagement\CategoryManagementIndexRequest;
use App\Services\CategoryManagement\CategoryManagementService;
use Inertia\Inertia;

class CategoryManagementController extends Controller
{
    public function __construct(private readonly CategoryManagementService $categories) {}

    public function index(CategoryManagementIndexRequest $request)
    {
        $user = $request->user();
        $data = $this->categories->index($user, $request->validated());
        $documents = $data['documents'];

        return Inertia::render('Category/CategoryManagement', [
            'categories' => $data['categories'],
            'documents' => $documents->items(),
            'pagination' => [
                'current_page' => $documents->currentPage(),
                'last_page' => $documents->lastPage(),
                'per_page' => $documents->perPage(),
                'total' => $documents->total(),
            ],
        ]);
    }

}

<?php

namespace App\Http\Controllers;

use App\Models\AdministratorBookCategory;
use App\Http\Requests\AdministratorBooks\AdministratorBookCategoryIndexRequest;
use App\Http\Requests\AdministratorBooks\SaveAdministratorBookCategoryRequest;
use App\Services\AdministratorBooks\AdministratorBookCategoriesService;
use Inertia\Inertia;

class AdministratorBookCategoryController extends Controller
{
    public function __construct(private readonly AdministratorBookCategoriesService $categories) {}

    public function index(AdministratorBookCategoryIndexRequest $request)
    {
        $search = (string) $request->validated('search', '');
        $categories = $this->categories->paginate($search);

        return Inertia::render('AdministratorBook/Categories', [
            'categories' => $categories->items(),
            'pagination' => [
                'current_page' => $categories->currentPage(),
                'last_page' => $categories->lastPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
            ],
            'search' => $search,
        ]);
    }

    public function store(SaveAdministratorBookCategoryRequest $request)
    {
        $this->categories->create($request->validated());

        return redirect()->route('administrator-book-categories.index')
            ->with('success', 'Book category created successfully!');
    }

    public function update(SaveAdministratorBookCategoryRequest $request, AdministratorBookCategory $administratorBookCategory)
    {
        $this->categories->update($administratorBookCategory, $request->validated());

        return redirect()->route('administrator-book-categories.index')
            ->with('success', 'Book category updated successfully!');
    }

    public function destroy(AdministratorBookCategory $administratorBookCategory)
    {
        $bookCount = $this->categories->bookCount($administratorBookCategory);

        if ($bookCount > 0) {
            return redirect()->route('administrator-book-categories.index')
                ->with('error', "Cannot delete: {$bookCount} book(s) still use this category.");
        }

        $this->categories->delete($administratorBookCategory);

        return redirect()->route('administrator-book-categories.index')
            ->with('success', 'Book category deleted successfully!');
    }
}

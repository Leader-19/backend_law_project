<?php

namespace App\Http\Controllers;

use App\Models\AdministratorBook;
use App\Models\AdministratorBookCategory;
use App\Models\SubscriptionPlan;
use App\Http\Requests\AdministratorBooks\AdministratorBookIndexRequest;
use App\Http\Requests\AdministratorBooks\SaveAdministratorBookRequest;
use App\Services\AdministratorBooks\AdministratorBooksService;
use Inertia\Inertia;

class AdministratorBookController extends Controller
{
    public function __construct(private readonly AdministratorBooksService $books) {}

    public function index(AdministratorBookIndexRequest $request)
    {
        $filters = $request->validated();
        $search = $filters['search'] ?? '';
        $categoryId = $filters['category_id'] ?? null;
        $books = $this->books->paginate($search, $categoryId);

        return Inertia::render('AdministratorBook/Index', [
            'books' => $books->items(),
            'pagination' => [
                'current_page' => $books->currentPage(),
                'last_page' => $books->lastPage(),
                'per_page' => $books->perPage(),
                'total' => $books->total(),
            ],
            'categories' => $this->books->categories(),
            'search' => $search,
            'selectedCategoryId' => $categoryId,
        ]);
    }

    public function create()
    {
        return Inertia::render('AdministratorBook/Create', ['categories' => $this->books->categories(), 'plans' => $this->books->plans()]);
    }

    public function store(SaveAdministratorBookRequest $request)
    {
        $validated = $request->validated();
        $this->books->create($validated, $request->file('file'));

        return redirect()->route('administrator-books.index')
            ->with('success', 'Administrator book created successfully!');
    }

    public function show(AdministratorBook $administratorBook)
    {
        $user = auth()->user();

        if (! $administratorBook->isAccessibleBy($user)) {
            $message = $administratorBook->subscriptionPlans()->exists()
                ? 'This book requires an active subscription. Please upgrade your plan to read it.'
                : 'You need an active subscription to read this book.';

            return redirect()->route('billing.pricing')->with('error', $message);
        }

        return Inertia::render('AdministratorBook/Show', [
            'book' => [
                ...$administratorBook->only(['id', 'title', 'name', 'description', 'file_path']),
                'file_url' => $administratorBook->file_url,
                'category' => $administratorBook->category?->only(['id', 'name']),
                'plans' => $administratorBook->subscriptionPlans->map(
                    fn (SubscriptionPlan $plan) => ['id' => $plan->id, 'name' => $plan->name]
                )->all(),
            ],
        ]);
    }

    public function edit(AdministratorBook $administratorBook)
    {
        return Inertia::render('AdministratorBook/Update', [
            'categories' => $this->books->categories(),
            'plans' => $this->books->plans(),
            'book' => [
                ...$administratorBook->only([
                    'id', 'title', 'name', 'description',
                    'administrator_book_category_id', 'file_path',
                ]),
                'file_url' => $administratorBook->file_url,
                'plan_ids' => $administratorBook->subscriptionPlans->pluck('id')->all(),
            ],
        ]);
    }

    public function update(SaveAdministratorBookRequest $request, AdministratorBook $administratorBook)
    {
        $this->books->update($administratorBook, $request->validated(), $request->file('file'));

        return redirect()->route('administrator-books.index')
            ->with('success', 'Administrator book updated successfully!');
    }

    public function destroy(AdministratorBook $administratorBook)
    {
        $this->books->delete($administratorBook);

        return redirect()->route('administrator-books.index')
            ->with('success', 'Administrator book deleted successfully!');
    }

    /** Stream the uploaded file for reading (subscription-gated). */
    public function read(AdministratorBook $administratorBook)
    {
        $user = auth()->user();

        if (! $administratorBook->isAccessibleBy($user)) {
            $message = $administratorBook->subscriptionPlans()->exists()
                ? 'This book requires an active subscription. Please upgrade your plan to read it.'
                : 'You need an active subscription to read this book.';

            return redirect()->route('billing.pricing')->with('error', $message);
        }

        abort_unless($administratorBook->file_path, 404, 'This book has no attached file.');

        return $this->books->download($administratorBook);
    }

}

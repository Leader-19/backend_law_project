<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Http\Requests\Contacts\StoreContactMessageRequest;
use App\Services\Contacts\ContactMessagesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function __construct(private readonly ContactMessagesService $messages) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $messages = $this->messages->paginateForUser($user);

        return Inertia::render('Contact/Index', [
            'messages' => $messages,
        ]);
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $user = $request->user();

        $this->messages->create($validated, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Message sent successfully. We will get back to you soon.',
            ], 201);
        }

        return back()->with('success', 'Message sent successfully. We will get back to you soon.');
    }

    public function show(Request $request, ContactMessage $contactMessage): Response
    {
        $user = $request->user();

        // Users can only view their own messages
        abort_unless($contactMessage->user_id === $user->id, 403);

        return Inertia::render('Contact/Show', [
            'message' => $contactMessage,
        ]);
    }
}

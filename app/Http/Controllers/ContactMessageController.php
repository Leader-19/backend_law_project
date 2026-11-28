<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Http\Requests\Contacts\ReplyContactMessageRequest;
use App\Http\Requests\Contacts\ContactMessageIndexRequest;
use App\Services\Contacts\ContactMessagesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactMessageController extends Controller
{
    public function __construct(private readonly ContactMessagesService $messages) {}

    public function index(ContactMessageIndexRequest $request): Response
    {
        $filters = $request->validated();
        $status = $filters['status'] ?? 'all';
        $search = $filters['search'] ?? '';
        $data = $this->messages->paginateForAdmin($status, $search);

        return Inertia::render('Contact/Admin/Index', [
            'messages' => $data['messages'],
            'currentStatus' => $status,
            'counts' => $data['counts'],
            'search' => $search,
        ]);
    }

    public function show(ContactMessage $contactMessage): Response
    {
        $contactMessage = $this->messages->show($contactMessage);

        return Inertia::render('Contact/Admin/Show', [
            'message' => $contactMessage,
        ]);
    }

    public function reply(ReplyContactMessageRequest $request, ContactMessage $contactMessage): RedirectResponse
    {
        $validated = $request->validated();

        $this->messages->reply($contactMessage, $validated['admin_reply']);

        return back()->with('success', 'Reply sent successfully.');
    }

    public function close(ContactMessage $contactMessage): RedirectResponse
    {
        $this->messages->close($contactMessage);

        return back()->with('success', 'Message closed.');
    }

    public function reopen(ContactMessage $contactMessage): RedirectResponse
    {
        $this->messages->reopen($contactMessage);

        return back()->with('success', 'Message reopened.');
    }

    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        $this->messages->delete($contactMessage);

        return back()->with('success', 'Message deleted.');
    }
}

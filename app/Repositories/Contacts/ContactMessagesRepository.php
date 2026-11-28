<?php

namespace App\Repositories\Contacts;

use App\Interfaces\Contacts\ContactMessagesInterface;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContactMessagesRepository implements ContactMessagesInterface
{
    public function paginateForUser(User $user): LengthAwarePaginator { return $user->contactMessages()->latest()->paginate(12); }
    public function paginateForAdmin(string $status, string $search): array
    {
        $messages = ContactMessage::with('user')->when($status !== 'all', fn ($q) => $q->where('status', $status))->when($search !== '', fn ($q) => $q->where(fn ($nested) => $nested->where('subject', 'like', "%{$search}%")->orWhere('message', 'like', "%{$search}%")->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%"))))->latest()->paginate(15);
        return ['messages' => $messages, 'counts' => ['all' => ContactMessage::count(), 'open' => ContactMessage::where('status', 'open')->count(), 'replied' => ContactMessage::where('status', 'replied')->count(), 'closed' => ContactMessage::where('status', 'closed')->count()]];
    }
    public function create(array $data, ?User $user): ContactMessage
    {
        return ContactMessage::create(['user_id' => $user?->id, 'guest_name' => $user ? null : ($data['guest_name'] ?? null), 'guest_email' => $user ? null : ($data['guest_email'] ?? null), 'subject' => $data['subject'], 'message' => $data['message'], 'status' => 'open']);
    }
    public function show(ContactMessage $message): ContactMessage { return $message->load('user'); }
    public function reply(ContactMessage $message, string $reply): void { $message->update(['admin_reply' => $reply, 'status' => 'replied', 'replied_at' => now()]); }
    public function setStatus(ContactMessage $message, string $status): void { $message->update(['status' => $status]); }
    public function delete(ContactMessage $message): void { $message->delete(); }
}

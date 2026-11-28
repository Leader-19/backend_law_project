<?php

namespace App\Interfaces\Contacts;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ContactMessagesInterface
{
    public function paginateForUser(User $user): LengthAwarePaginator;
    public function paginateForAdmin(string $status, string $search): array;
    public function create(array $data, ?User $user): ContactMessage;
    public function show(ContactMessage $message): ContactMessage;
    public function reply(ContactMessage $message, string $reply): void;
    public function setStatus(ContactMessage $message, string $status): void;
    public function delete(ContactMessage $message): void;
}

<?php

namespace App\Services\Contacts;

use App\Interfaces\Contacts\ContactMessagesInterface;
use App\Models\ContactMessage;
use App\Models\User;

class ContactMessagesService
{
    public function __construct(private readonly ContactMessagesInterface $repository) {}
    public function paginateForUser(User $user) { return $this->repository->paginateForUser($user); }
    public function paginateForAdmin(string $status, string $search): array { return $this->repository->paginateForAdmin($status, $search); }
    public function create(array $data, ?User $user): ContactMessage { return $this->repository->create($data, $user); }
    public function show(ContactMessage $message): ContactMessage { return $this->repository->show($message); }
    public function reply(ContactMessage $message, string $reply): void { $this->repository->reply($message, $reply); }
    public function close(ContactMessage $message): void { $this->repository->setStatus($message, 'closed'); }
    public function reopen(ContactMessage $message): void { $this->repository->setStatus($message, 'open'); }
    public function delete(ContactMessage $message): void { $this->repository->delete($message); }
}

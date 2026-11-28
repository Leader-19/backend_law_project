<?php

namespace App\Interfaces\Payments;

use App\Models\Payment;
use App\Models\UserSubscription;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PaymentsInterface
{
    public function paginate(array $filters): LengthAwarePaginator;
    public function find(int|string $id): ?Payment;
    public function pendingForSubscription(UserSubscription $subscription): Payment;
    public function update(Payment $payment, array $data): void;
    public function delete(Payment $payment): void;
    public function historyFor(User $user): LengthAwarePaginator;
}

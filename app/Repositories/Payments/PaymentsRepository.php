<?php

namespace App\Repositories\Payments;

use App\Interfaces\Payments\PaymentsInterface;
use App\Models\Payment;
use App\Models\UserSubscription;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PaymentsRepository implements PaymentsInterface
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Payment::with(['user:id,name,email', 'plan:id,name,price,currency,duration_days', 'reviewer:id,name'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when(($filters['search'] ?? '') !== '', function ($q) use ($filters) {
                $search = $filters['search'];
                $q->where(function ($query) use ($search) {
                    $query->where('receipt_reference', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest()->paginate(15)->withQueryString();
    }
    public function find(int|string $id): ?Payment { return Payment::find($id); }
    public function pendingForSubscription(UserSubscription $subscription): Payment { return $subscription->payments()->where('status', 'pending')->latest()->firstOrFail(); }
    public function update(Payment $payment, array $data): void { $payment->update($data); }
    public function delete(Payment $payment): void { $payment->subscription?->delete(); $payment->delete(); }
    public function historyFor(User $user): LengthAwarePaginator
    {
        return $user->payments()->with('plan:id,name')->latest()->paginate(15);
    }
}

<?php

namespace App\Services\Payments;

use App\Interfaces\Payments\PaymentsInterface;
use App\Models\Payment;
use App\Models\UserSubscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentsService
{
    public function __construct(private readonly PaymentsInterface $repository) {}
    public function paginate(array $filters) { return $this->repository->paginate($filters); }
    public function find(int|string $id): ?Payment { return $this->repository->find($id); }
    public function pendingForSubscription(UserSubscription $subscription): Payment { return $this->repository->pendingForSubscription($subscription); }
    public function update(Payment $payment, array $data): void { $this->repository->update($payment, $data); }
    public function historyFor(User $user) { return $this->repository->historyFor($user); }
    public function delete(Payment $payment): void
    {
        abort_if($payment->status === 'approved', 422, 'Approved payments cannot be deleted.');
        if ($payment->receipt_path && Storage::disk('public')->exists($payment->receipt_path)) {
            Storage::disk('public')->delete($payment->receipt_path);
        }
        DB::transaction(fn () => $this->repository->delete($payment));
    }
}

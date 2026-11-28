<?php

namespace App\Services\Payments;

use App\Services\ReceiptPaymentService;
use App\Services\TelegramPaymentNotifier;

class TelegramPaymentWebhookService
{
    public function __construct(
        private readonly TelegramPaymentNotifier $telegram,
        private readonly ReceiptPaymentService $payments,
        private readonly PaymentsService $paymentRecords,
    ) {}

    public function handle(?string $providedSecret, mixed $callback): int
    {
        $secret = (string) config('services.telegram.webhook_secret');
        abort_if($secret === '', 503, 'Telegram webhook secret is not configured.');
        abort_unless(hash_equals($secret, (string) $providedSecret), 403);

        if (! is_array($callback) || ! preg_match('/^payment:(\d+):(approve|reject):([a-f0-9]{32})$/', (string) ($callback['data'] ?? ''), $parts)) {
            return 204;
        }

        [, $id, $action, $signature] = $parts;
        if (! $this->telegram->validCallback((int) $id, $action, $signature)) {
            return 403;
        }

        $payment = $this->paymentRecords->find($id);
        $message = 'Payment was not found.';
        if ($payment?->status === 'pending') {
            $action === 'approve'
                ? $this->payments->approve($payment)
                : $this->payments->reject($payment, null, 'Rejected from Telegram');
            $message = $action === 'approve' ? 'Payment approved and subscription activated.' : 'Payment rejected.';
        } elseif ($payment) {
            $message = 'This payment has already been reviewed.';
        }

        $this->telegram->answerCallback((string) ($callback['id'] ?? ''), $message);

        return 204;
    }
}

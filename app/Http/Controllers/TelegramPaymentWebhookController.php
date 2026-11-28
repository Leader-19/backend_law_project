<?php

namespace App\Http\Controllers;

use App\Services\Payments\TelegramPaymentWebhookService;
use Illuminate\Http\Request;

class TelegramPaymentWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramPaymentWebhookService $webhook)
    {
        $status = $webhook->handle(
            $request->header('X-Telegram-Bot-Api-Secret-Token'),
            $request->input('callback_query'),
        );

        return response()->noContent($status);
    }
}

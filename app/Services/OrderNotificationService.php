<?php

namespace App\Services;

use App\Mail\OrderNotificationMail;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderNotificationService
{
    public function __construct(private MetaWhatsAppCloudApiService $whatsapp) {}

    public function send(Order $order, string $headline, string $intro): void
    {
        if (! empty($order->customer_email)) {
            try {
                $order->loadMissing('items');
                Mail::to($order->customer_email)->send(new OrderNotificationMail($order, $headline, $intro));
            } catch (\Throwable $e) {
                Log::warning('Failed to send order notification email', [
                    'order' => $order->order_number,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->whatsapp->sendOrderUpdate($order, $headline, $intro);
    }
}

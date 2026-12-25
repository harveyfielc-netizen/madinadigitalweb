<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaWhatsAppCloudApiService
{
    public function sendOrderUpdate(Order $order, string $headline, string $intro): void
    {
        if (! $order->whatsapp_notifications_opt_in) {
            return;
        }

        $accessToken = config('services.meta_whatsapp.access_token');
        $phoneNumberId = config('services.meta_whatsapp.phone_number_id');
        $graphApiVersion = config('services.meta_whatsapp.graph_api_version');
        $templateName = config('services.meta_whatsapp.order_update_template');
        $templateLanguage = config('services.meta_whatsapp.template_language');
        $missingConfiguration = [];
        $invalidConfiguration = [];

        foreach ([
            'access_token' => $accessToken,
            'phone_number_id' => $phoneNumberId,
            'graph_api_version' => $graphApiVersion,
            'order_update_template' => $templateName,
            'template_language' => $templateLanguage,
        ] as $key => $value) {
            if (! is_string($value) || trim($value) === '') {
                $missingConfiguration[] = $key;
            }
        }

        if (is_string($graphApiVersion) && trim($graphApiVersion) !== '' && ! preg_match('/^v\d+\.\d+$/D', $graphApiVersion)) {
            $invalidConfiguration[] = 'graph_api_version';
        }
        if (is_string($phoneNumberId) && trim($phoneNumberId) !== '' && ! preg_match('/^\d+$/D', $phoneNumberId)) {
            $invalidConfiguration[] = 'phone_number_id';
        }

        if ($missingConfiguration !== [] || $invalidConfiguration !== []) {
            Log::warning('Meta WhatsApp Cloud API is not configured for an opted-in order.', [
                'order' => $order->order_number,
                'missing_configuration' => $missingConfiguration,
                'invalid_configuration' => $invalidConfiguration,
            ]);

            return;
        }

        $recipient = $this->normalizePhoneNumber($order->customer_phone);
        if ($recipient === null) {
            Log::warning('Meta WhatsApp notification skipped because the order phone number is invalid.', [
                'order' => $order->order_number,
            ]);

            return;
        }

        $url = sprintf('https://graph.facebook.com/%s/%s/messages', $graphApiVersion, $phoneNumberId);
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $recipient,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $templateLanguage],
                'components' => [[
                    'type' => 'body',
                    'parameters' => [
                        ['type' => 'text', 'text' => $order->customer_name],
                        ['type' => 'text', 'text' => $order->order_number],
                        ['type' => 'text', 'text' => $headline],
                        ['type' => 'text', 'text' => $intro],
                    ],
                ]],
            ],
        ];

        try {
            $response = Http::acceptJson()
                ->withToken($accessToken)
                ->timeout(10)
                ->post($url, $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Meta WhatsApp Cloud API connection failed.', [
                'order' => $order->order_number,
                'error' => $exception->getMessage(),
            ]);

            return;
        }

        if (! $response->successful()) {
            Log::warning('Meta WhatsApp Cloud API rejected an order notification.', [
                'order' => $order->order_number,
                'http_status' => $response->status(),
                'meta_error_code' => $response->json('error.code'),
                'meta_error_message' => $response->json('error.message'),
            ]);

            return;
        }

        $messageId = $response->json('messages.0.id');
        if (! is_string($messageId) || $messageId === '') {
            Log::warning('Meta WhatsApp Cloud API returned no message ID for an order notification.', [
                'order' => $order->order_number,
                'http_status' => $response->status(),
            ]);

            return;
        }

        Log::info('Meta WhatsApp Cloud API accepted an order notification.', [
            'order' => $order->order_number,
            'message_id' => $messageId,
        ]);
    }

    private function normalizePhoneNumber(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (strlen($digits) < 8 || strlen($digits) > 15 || str_starts_with($digits, '0')) {
            return null;
        }

        return $digits;
    }
}

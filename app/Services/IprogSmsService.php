<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IprogSmsService
{
    private const API_URL = 'https://www.iprogsms.com/api/v1/sms_messages';

    public function sendOrderConfirmation(Order $order): void
    {
        $this->send($order, "FruitExpress: Order {$order->order_number} received. Total: PHP ".number_format((float) $order->total, 2).'.');
    }

    public function sendPaymentUpdate(Order $order, string $paymentStatus): void
    {
        $status = match ($paymentStatus) {
            'paid' => 'confirmed',
            'failed' => 'failed',
            default => null,
        };

        if ($status === null) {
            return;
        }

        $this->send($order, "FruitExpress: Payment for order {$order->order_number} is {$status}.");
    }

    public function sendOrderStatusUpdate(Order $order, string $status): void
    {
        $label = str_replace('_', ' ', $status);
        $this->send($order, "FruitExpress: Order {$order->order_number} status: {$label}.");
    }

    public function sendDeliveryUpdate(Order $order, string $status): void
    {
        $label = str_replace('_', ' ', $status);
        $this->send($order, "FruitExpress: Delivery update for order {$order->order_number}: {$label}.");
    }

    private function send(Order $order, string $message): void
    {
        if (! $order->sms_notifications_enabled) {
            return;
        }

        $apiToken = config('services.iprog_sms.api_token');
        if (! is_string($apiToken) || trim($apiToken) === '') {
            Log::warning('IPROG SMS was not sent because the API token is not configured.', [
                'order_id' => $order->id,
            ]);

            return;
        }

        try {
            $response = Http::asJson()
                ->connectTimeout(3)
                ->timeout(8)
                ->post(self::API_URL, [
                    'api_token' => $apiToken,
                    'phone_number' => $this->normalizePhilippineNumber($order->phone),
                    'message' => $message,
                    'sms_provider' => (int) config('services.iprog_sms.sms_provider', 0),
                ]);
        } catch (ConnectionException) {
            Log::warning('IPROG SMS request could not connect.', [
                'order_id' => $order->id,
            ]);

            return;
        }

        $providerStatus = $response->json('status');
        $messageId = $response->json('message_id');
        $acceptedStatus = (is_numeric($providerStatus) && (int) $providerStatus === 200)
            || (is_string($providerStatus) && strtolower(trim($providerStatus)) === 'success')
            || ($providerStatus === null && is_string($messageId) && trim($messageId) !== '');

        if (! $response->successful() || ! $acceptedStatus) {
            Log::warning('IPROG SMS did not confirm acceptance of the notification.', [
                'order_id' => $order->id,
                'http_status' => $response->status(),
                'provider_status' => is_scalar($providerStatus) ? $providerStatus : null,
            ]);
        }
    }

    private function normalizePhilippineNumber(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            return '63'.substr($digits, 1);
        }

        if (str_starts_with($digits, '63')) {
            return $digits;
        }

        return $digits;
    }
}

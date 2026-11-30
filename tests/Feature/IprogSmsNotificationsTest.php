<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IprogSmsNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_enabled_order_sends_confirmation_and_event_updates_after_commit(): void
    {
        config()->set('services.iprog_sms.api_token', 'test-api-token');
        Http::fake([
            'www.iprogsms.com/api/v1/sms_messages' => Http::response([
                'status' => 200,
                'message' => 'SMS queued',
                'message_id' => 'test-message',
            ]),
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::create($this->orderAttributes($customer, true));

        DB::commit();

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://www.iprogsms.com/api/v1/sms_messages'
                && $request->data()['api_token'] === 'test-api-token'
                && $request->data()['phone_number'] === '639123456789'
                && str_contains($request->data()['message'], 'Order F2W-SMS-1 received')
                && ! str_contains($request->url(), 'test-api-token');
        });

        $order->update(['payment_status' => 'paid']);
        $order->update(['status' => 'out_for_delivery']);

        Http::assertSentCount(3);
        Http::assertSent(function (Request $request): bool {
            return str_contains($request->data()['message'], 'Payment for order F2W-SMS-1 is confirmed');
        });
        Http::assertSent(function (Request $request): bool {
            return str_contains($request->data()['message'], 'Delivery update for order F2W-SMS-1: out for delivery');
        });
    }

    public function test_legacy_order_without_sms_notifications_enabled_does_not_send_messages(): void
    {
        config()->set('services.iprog_sms.api_token', 'test-api-token');
        Http::fake();

        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::create($this->orderAttributes($customer, false));
        DB::commit();

        $order->update(['status' => 'preparing']);

        Http::assertNothingSent();
    }

    public function test_iprog_service_skips_sending_when_no_token_is_configured(): void
    {
        config()->set('services.iprog_sms.api_token', null);
        Http::fake();

        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::create($this->orderAttributes($customer, true));

        app(\App\Services\IprogSmsService::class)->sendOrderConfirmation($order);

        Http::assertNothingSent();
    }

    private function orderAttributes(User $customer, bool $smsEnabled): array
    {
        return [
            'user_id' => $customer->id,
            'order_number' => 'F2W-SMS-1',
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'full_name' => $customer->name,
            'phone' => '+63 912-345-6789',
            'sms_notifications_enabled' => $smsEnabled,
            'street_address' => '1 Main Street',
            'barangay' => 'Poblacion',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'subtotal' => 100,
            'shipping' => 50,
            'total' => 150,
        ];
    }
}

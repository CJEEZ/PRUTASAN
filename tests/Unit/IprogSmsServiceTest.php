<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Services\IprogSmsService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class IprogSmsServiceTest extends TestCase
{
    public function test_success_acknowledgement_is_not_logged_as_rejected(): void
    {
        config()->set('services.iprog_sms.api_token', 'test-api-token');
        Http::fake([
            'www.iprogsms.com/api/v1/sms_messages' => Http::response([
                'status' => 'success',
                'message_id' => 'test-message',
            ]),
        ]);
        Log::spy();

        $order = new Order([
            'order_number' => 'F2W-SMS-1',
            'phone' => '09123456789',
            'total' => 150,
            'sms_notifications_enabled' => true,
        ]);

        app(IprogSmsService::class)->sendOrderConfirmation($order);

        Http::assertSentCount(1);
        Log::shouldNotHaveReceived('warning');
    }

    public function test_message_id_without_status_is_treated_as_an_acceptance(): void
    {
        config()->set('services.iprog_sms.api_token', 'test-api-token');
        Http::fake([
            'www.iprogsms.com/api/v1/sms_messages' => Http::response([
                'message_id' => 'test-message',
            ]),
        ]);
        Log::spy();

        $order = new Order([
            'order_number' => 'F2W-SMS-1',
            'phone' => '09123456789',
            'total' => 150,
            'sms_notifications_enabled' => true,
        ]);

        app(IprogSmsService::class)->sendOrderConfirmation($order);

        Http::assertSentCount(1);
        Log::shouldNotHaveReceived('warning');
    }
}

<?php

namespace Tests\Unit;

use App\Http\Requests\StorePaymentMethodRequest;
use App\Http\Requests\UpdatePaymentMethodRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class PaymentMethodRequestValidationTest extends TestCase
{
    public function test_store_request_accepts_each_supported_payment_method(): void
    {
        $this->assertPaymentMethodsPass(StorePaymentMethodRequest::class);
    }

    public function test_update_request_accepts_each_supported_payment_method(): void
    {
        $this->assertPaymentMethodsPass(UpdatePaymentMethodRequest::class);
    }

    public function test_payment_method_modal_posts_to_the_current_host(): void
    {
        $html = view('profile.payment-method-modal', ['errors' => new ViewErrorBag()])->render();

        $this->assertStringContainsString('action="/payment-methods"', $html);
    }

    public function test_admin_payment_method_modal_uses_the_admin_save_route(): void
    {
        $this->actingAs(new User(['role' => 'admin']));
        $html = view('profile.payment-method-modal', ['errors' => new ViewErrorBag()])->render();

        $this->assertStringContainsString('action="/admin/financial/bank-cards"', $html);
    }

    private function assertPaymentMethodsPass(string $requestClass): void
    {
        $inputs = [
            [
                'type' => 'bank',
                'bank_name' => 'Example Bank',
                'account_name' => 'Platform Admin',
                'account_number' => '12345678',
            ],
            [
                'type' => 'card',
                'card_type' => 'gcash',
                'card_holder_name' => 'Platform Admin',
                'card_number' => '09123456789',
            ],
        ];

        foreach (['maya', 'bdo'] as $cardType) {
            $inputs[] = [
                'type' => 'card',
                'card_type' => $cardType,
                'card_holder_name' => 'Platform Admin',
                'card_number' => '4111111111111111',
                'expiry_month' => '12',
                'expiry_year' => (string) now()->addYear()->year,
            ];
        }

        foreach ($inputs as $input) {
            $request = $requestClass::create('/', 'POST', $input);
            $validator = Validator::make($request->all(), $request->rules());

            $this->assertTrue(
                $validator->passes(),
                $requestClass . ' rejected ' . ($input['card_type'] ?? $input['type']) . ': ' . $validator->errors()->toJson()
            );
        }
    }
}

<?php

namespace Tests\Feature;

use App\Http\Controllers\CheckoutController;
use App\Services\GeocodingService;
use App\Services\OrientalMindoroLocationService;
use App\Services\PayMongoService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrientalMindoroCheckoutValidationTest extends TestCase
{
    public function test_checkout_rejects_out_of_province_and_invalid_barangay_data(): void
    {
        $request = Request::create('/checkout', 'POST', [
            'name' => 'Test Customer',
            'phone' => '09123456789',
            'address' => '123 Main Street',
            'barangay' => 'Poblacion',
            'city' => 'Cebu City',
            'province' => 'Cebu',
            'postal_code' => '6000',
            'payment_method' => 'cod',
        ]);

        try {
            app(CheckoutController::class)->process(
                $request,
                app(PayMongoService::class),
                app(GeocodingService::class),
                app(OrientalMindoroLocationService::class),
            );
            $this->fail('Checkout should reject delivery addresses outside Oriental Mindoro.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('city', $exception->errors());
            $this->assertArrayHasKey('province', $exception->errors());
            $this->assertArrayHasKey('postal_code', $exception->errors());
            $this->assertArrayHasKey('barangay', $exception->errors());
        }
    }

    public function test_checkout_rejects_a_barangay_that_does_not_belong_to_the_selected_municipality(): void
    {
        $request = Request::create('/checkout', 'POST', [
            'name' => 'Test Customer',
            'phone' => '09123456789',
            'address' => '123 Main Street',
            'barangay' => 'Alag',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'payment_method' => 'cod',
        ]);

        try {
            app(CheckoutController::class)->process(
                $request,
                app(PayMongoService::class),
                app(GeocodingService::class),
                app(OrientalMindoroLocationService::class),
            );
            $this->fail('Checkout should reject a barangay from another municipality.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('barangay', $exception->errors());
        }
    }
}

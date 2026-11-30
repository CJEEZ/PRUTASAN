<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class PayMongoQrCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_creates_a_paymongo_qrph_session_and_redirects_to_it(): void
    {
        config(['services.paymongo.secret_key' => 'sk_test_example']);
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([], 200),
            'https://api.paymongo.com/v1/checkout_sessions' => Http::response([
                'data' => [
                    'id' => 'cs_test_qrph',
                    'attributes' => [
                        'checkout_url' => 'https://checkout.paymongo.com/cs_test_qrph',
                    ],
                ],
            ], 201),
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'QR Fruits', 'slug' => 'qr-fruits']);
        $product = Product::create([
            'name' => 'QR Mango',
            'price' => 100,
            'stock' => 5,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
        ]);
        Session::put('shopping_cart', [$product->id => 2]);

        $response = $this->actingAs($customer)->post(route('checkout.process'), [
            'name' => 'QR Customer',
            'phone' => '09123456789',
            'address' => '123 Main Street',
            'barangay' => 'Poblacion I',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'payment_method' => 'qrph',
        ]);

        $response->assertRedirect('https://checkout.paymongo.com/cs_test_qrph');
        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'payment_method' => 'qrph',
            'paymongo_checkout_session_id' => 'cs_test_qrph',
            'total' => 250,
        ]);
        $this->assertSame(3, $product->fresh()->stock);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.paymongo.com/v1/checkout_sessions'
                && $request->data()['data']['attributes']['payment_method_types'] === ['qrph'];
        });
    }

    public function test_checkout_shows_qrph_as_an_online_payment_option_when_paymongo_is_configured(): void
    {
        config(['services.paymongo.secret_key' => 'sk_test_example']);

        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'QR Display Fruits', 'slug' => 'qr-display-fruits']);
        $product = Product::create([
            'name' => 'Display Mango',
            'price' => 100,
            'stock' => 5,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
        ]);
        Session::put('shopping_cart', [$product->id => 1]);

        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('value="qrph"', false)
            ->assertSee('QR Ph Payment')
            ->assertSee('Pay securely with a QR code from PayMongo checkout.');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShippingFee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class DirectBuyCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_buy_creates_checkout_session_and_keeps_cart_items_when_canceled(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $category = Category::create(['name' => 'Fruits', 'slug' => 'fruits']);
        $product = Product::create([
            'name' => 'Mango',
            'price' => 100,
            'stock' => 10,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
        ]);

        Session::put('shopping_cart', [
            $product->id => 2,
        ]);

        $this->actingAs($user)
            ->post(route('checkout.direct-buy', $product))
            ->assertRedirect(route('checkout.show'));

        $this->assertTrue(Session::has('direct_buy_product_id'));
        $this->assertSame($product->id, Session::get('direct_buy_product_id'));
        $this->assertSame(2, Session::get('shopping_cart')[$product->id]);

        $response = $this->actingAs($user)
            ->get(route('checkout.show'));

        $response->assertOk();
        $response->assertSee('Mango');

        $this->actingAs($user)
            ->get(route('checkout.cancel'))
            ->assertRedirect(route('cart.show'));

        $this->assertSame([ $product->id => 3 ], Session::get('shopping_cart'));
        $this->assertFalse(Session::has('direct_buy_product_id'));
    }

    public function test_cod_checkout_creates_order(): void
    {
        config()->set('services.iprog_sms.api_token', 'test-api-token');
        app(ShippingFee::class)->saveAmount(75);
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([], 200),
        ]);
        $user = User::create([
            'name' => 'COD Customer',
            'email' => 'cod@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $seller = User::create([
            'name' => 'Cabbage Seller',
            'email' => 'seller-cabbage@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
        ]);
        $category = Category::create(['name' => 'Vegetables', 'slug' => 'vegetables-cod']);
        $product = Product::create([
            'name' => 'Cabbage',
            'price' => 50,
            'stock' => 5,
            'description' => 'Fresh cabbage',
            'category_id' => $category->id,
            'seller_id' => $seller->id,
        ]);

        Session::put('shopping_cart', [$product->id => 2]);

        $response = $this->actingAs($user)->post(route('checkout.process'), [
            'name' => 'COD Customer',
            'phone' => '09123456789',
            'address' => '123 Main Street',
            'barangay' => 'Poblacion I',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'payment_method' => 'cod',
        ]);

        $response->assertRedirect(route('profile.show'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'payment_method' => 'cod',
            'shipping' => 75,
            'total' => 175,
            'tax_rate' => '2.00',
            'tax_amount' => '3.43',
            'tax_shipping' => true,
            'sms_notifications_enabled' => true,
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'tax_rate' => '2.00',
            'tax_amount' => '1.96',
            'commission_amount' => '9.80',
        ]);
        $this->assertSame(3, $product->fresh()->stock);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(Order::SHIPPING_METHOD_IN_HOUSE_RIDER, $order->shipping_method);
        $this->assertMatchesRegularExpression('/^FEX-\d{8}-[A-Z0-9]{8}$/', $order->tracking_number);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'status' => 'ready_for_pickup',
        ]);
        $this->assertSame($order->tracking_number, $shipment->tracking_number);

        $threadKey = 'users:' . min($user->id, $seller->id) . ':' . max($user->id, $seller->id);
        $conversation = Conversation::where('thread_key', $threadKey)->firstOrFail();
        $message = Inquiry::where('conversation_id', $conversation->id)->firstOrFail();

        $this->assertSame($user->id, $message->sender_id);
        $this->assertSame($seller->id, $message->recipient_id);
        $this->assertStringContainsString('Status: Pending', $message->message);
        $this->assertStringContainsString('Cabbage x 2', $message->message);
        $this->assertStringContainsString('Your items subtotal: ₱100.00', $message->message);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $seller->id,
            'type' => 'message',
            'order_id' => $order->id,
        ]);
    }

    public function test_farm_pickup_waives_shipping_and_seller_commission_and_needs_no_delivery_address(): void
    {
        app(ShippingFee::class)->saveAmount(75);
        $customer = User::create([
            'name' => 'Pickup Customer',
            'email' => 'farm-pickup@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $seller = User::create([
            'name' => 'Farm Seller',
            'email' => 'farm-seller@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
        ]);
        $category = Category::create(['name' => 'Pickup Produce', 'slug' => 'pickup-produce']);
        $product = Product::create([
            'name' => 'Farm Pickup Mango',
            'price' => 100,
            'stock' => 5,
            'category_id' => $category->id,
            'seller_id' => $seller->id,
        ]);
        Session::put('shopping_cart', [$product->id => 1]);

        $response = $this->actingAs($customer)->post(route('checkout.process'), [
            'name' => $customer->name,
            'phone' => '09123456789',
            'shipping_method' => Order::SHIPPING_METHOD_FARM_PICKUP,
            'payment_method' => 'cod',
        ]);

        $response->assertRedirect(route('profile.show'));
        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $this->assertSame(Order::SHIPPING_METHOD_FARM_PICKUP, $order->shipping_method);
        $this->assertSame('0.00', $order->shipping);
        $this->assertSame('0.00', $order->commission_rate);
        $this->assertMatchesRegularExpression('/^FEX-\d{8}-[A-Z0-9]{8}$/', $order->tracking_number);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'commission_rate' => '0.00',
            'commission_amount' => '0.00',
        ]);
        $this->assertDatabaseMissing('shipments', ['order_id' => $order->id]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DriverApplication;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerOrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_status_updates_do_not_change_product_stock(): void
    {
        [$seller, $order, $product] = $this->createSellerOrder();

        $this->actingAs($seller)
            ->patch(route('seller.orders.status', $order), ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_seller_cannot_change_order_or_shipment_after_rider_handoff(): void
    {
        [$seller, $order, $product] = $this->createSellerOrder('shipped');
        $rider = User::create([
            'name' => 'Assigned Rider',
            'email' => 'assigned-rider@example.com',
            'password' => bcrypt('password123'),
            'role' => 'driver',
        ]);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'driver_id' => $rider->id,
            'tracking_number' => 'TRACK-2001',
            'status' => 'in_transit',
        ]);

        $this->actingAs($seller)
            ->patch(route('seller.orders.status', $order), ['status' => 'cancelled'])
            ->assertSessionHas('error');

        $this->actingAs($seller)
            ->post(route('seller.orders.ship', $order), [
                'tracking_number' => 'CHANGED-TRACKING',
                'carrier' => 'Changed Carrier',
            ])
            ->assertSessionHas('error');

        $this->actingAs($seller)
            ->get(route('seller.orders.detail', $order))
            ->assertOk()
            ->assertSee('Delivery status')
            ->assertSee('Assigned Rider')
            ->assertDontSee('name="status"')
            ->assertDontSee('Save action status');

        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertSame('in_transit', $shipment->fresh()->status);
        $this->assertSame('TRACK-2001', $shipment->fresh()->tracking_number);
        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_rider_delivery_updates_change_only_order_and_shipment_statuses(): void
    {
        [$seller, $order, $product] = $this->createSellerOrder('shipped');
        $rider = User::create([
            'name' => 'Delivery Rider',
            'email' => 'delivery-rider@example.com',
            'password' => bcrypt('password123'),
            'role' => 'driver',
        ]);
        DriverApplication::create([
            'user_id' => $rider->id,
            'license_serial_number' => 'LIC-2001',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'driver_id' => $rider->id,
            'tracking_number' => 'TRACK-2002',
            'status' => 'in_transit',
        ]);

        $this->actingAs($rider)
            ->patch(route('driver.shipments.update', $shipment), [
                'status' => 'delivered',
                'location' => 'Central',
                'latitude' => 13.1631,
                'longitude' => 121.2882,
            ])
            ->assertRedirect();

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertSame('delivered', $shipment->fresh()->status);
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertSame(13.1631, (float) $order->fresh()->driver_latitude);
        $this->assertNotNull($order->fresh()->driver_location_updated_at);

        $this->actingAs($rider)
            ->patch(route('driver.shipments.update', $shipment), [
                'status' => 'out_for_delivery',
                'latitude' => 13.1631,
                'longitude' => 121.2882,
            ])
            ->assertSessionHas('error');

        $this->assertSame('delivered', $shipment->fresh()->status);
        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_rider_dashboard_shows_the_geocoded_delivery_destination(): void
    {
        [, $order] = $this->createSellerOrder('shipped');
        $order->update([
            'latitude' => 13.1631,
            'longitude' => 121.2882,
        ]);
        $rider = User::create([
            'name' => 'Map Rider',
            'email' => 'map-rider@example.com',
            'password' => bcrypt('password123'),
            'role' => 'driver',
        ]);
        DriverApplication::create([
            'user_id' => $rider->id,
            'license_serial_number' => 'LIC-2002',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);
        Shipment::create([
            'order_id' => $order->id,
            'driver_id' => $rider->id,
            'tracking_number' => 'TRACK-2003',
            'status' => 'in_transit',
        ]);

        $this->actingAs($rider)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('data-rider-destination-map', false)
            ->assertSee('data-latitude="13.1631"', false)
            ->assertSee('data-longitude="121.2882"', false)
            ->assertSee('Open destination in Maps');
    }

    private function createSellerOrder(string $status = 'pending'): array
    {
        $seller = User::create([
            'name' => 'Test Seller',
            'email' => 'seller-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
            'seller_status' => 'approved',
        ]);
        $customer = User::create([
            'name' => 'Test Customer',
            'email' => 'customer-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $category = Category::create([
            'name' => 'Produce '.uniqid(),
            'slug' => 'produce-'.uniqid(),
        ]);
        $product = Product::create([
            'name' => 'Mango',
            'price' => 100,
            'stock' => 8,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
            'seller_id' => $seller->id,
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORDER-'.strtoupper(uniqid()),
            'status' => $status,
            'full_name' => $customer->name,
            'phone' => '09123456789',
            'street_address' => '1 Main Street',
            'barangay' => 'Central',
            'city' => 'Test City',
            'province' => 'Test Province',
            'postal_code' => '1000',
            'subtotal' => 100,
            'shipping' => 0,
            'total' => 100,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 100,
            'subtotal' => 100,
        ]);

        return [$seller, $order, $product];
    }
}

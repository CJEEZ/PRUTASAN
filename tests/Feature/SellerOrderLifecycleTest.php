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

    public function test_seller_can_update_order_status_and_tracking_in_one_action(): void
    {
        [$seller, $order, $product] = $this->createSellerOrder();

        $this->actingAs($seller)
            ->get(route('seller.orders'))
            ->assertOk()
            ->assertSee('Order and delivery status')
            ->assertSee('Tracking number')
            ->assertSee('Update status and notify customer')
            ->assertDontSee('Add Tracking');

        $this->actingAs($seller)
            ->patch(route('seller.orders.status', $order), [
                'status' => 'ready_for_pickup',
                'tracking_number' => 'TRACK-3001',
                'carrier' => 'Farm Express',
            ])
            ->assertRedirect();

        $this->assertSame('ready_for_pickup', $order->fresh()->status);
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->id,
            'tracking_number' => 'TRACK-3001',
            'carrier' => 'Farm Express',
            'status' => 'ready_for_pickup',
        ]);
    }

    public function test_seller_can_mark_order_ready_without_manually_providing_tracking(): void
    {
        [$seller, $order] = $this->createSellerOrder();

        $this->actingAs($seller)
            ->patch(route('seller.orders.status', $order), ['status' => 'ready_for_pickup'])
            ->assertRedirect();

        $this->assertSame('ready_for_pickup', $order->fresh()->status);
        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->id,
            'status' => 'ready_for_pickup',
        ]);
        $this->assertNotEmpty($order->fresh()->shipment->tracking_number);

        $rider = User::create([
            'name' => 'Ready Pickup Rider',
            'email' => 'ready-pickup-rider@example.com',
            'password' => bcrypt('password123'),
            'role' => 'driver',
            'driver_available' => true,
        ]);
        DriverApplication::create([
            'user_id' => $rider->id,
            'license_serial_number' => 'LIC-READY-PICKUP-RIDER',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);

        $this->actingAs($rider)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Accept order');

        $this->post(route('driver.shipments.claim', $order->shipment))
            ->assertRedirect()
            ->assertSessionHas('success', 'Pickup accepted. The seller will continue to manage delivery status updates.');

        $this->assertSame($rider->id, $order->fresh()->shipment->driver_id);
        $this->assertSame('ready_for_pickup', $order->fresh()->status);
    }

    public function test_seller_status_update_synchronizes_an_existing_shipment(): void
    {
        [$seller, $order] = $this->createSellerOrder();
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'tracking_number' => 'TRACK-3002',
            'carrier' => 'Farm Express',
            'status' => 'preparing',
        ]);

        $this->actingAs($seller)
            ->patch(route('seller.orders.status', $order), ['status' => 'ready_for_pickup'])
            ->assertRedirect();

        $this->assertSame('ready_for_pickup', $order->fresh()->status);
        $this->assertSame('ready_for_pickup', $shipment->fresh()->status);
        $this->assertSame('TRACK-3002', $shipment->fresh()->tracking_number);
    }

    public function test_seller_can_complete_farm_pickup_without_creating_a_shipment(): void
    {
        [$seller, $order] = $this->createSellerOrder();
        $order->update(['shipping_method' => Order::SHIPPING_METHOD_FARM_PICKUP]);

        $this->actingAs($seller)
            ->patch(route('seller.orders.status', $order), ['status' => 'ready_for_pickup'])
            ->assertRedirect();

        $this->assertSame('ready_for_pickup', $order->fresh()->status);
        $this->assertDatabaseMissing('shipments', ['order_id' => $order->id]);

        $this->actingAs($seller)
            ->from(route('seller.orders.detail', $order))
            ->patch(route('seller.orders.status', $order), ['status' => 'out_for_delivery'])
            ->assertRedirect(route('seller.orders.detail', $order))
            ->assertSessionHasErrors('status');

        $this->assertSame('ready_for_pickup', $order->fresh()->status);

        $this->actingAs($seller)
            ->patch(route('seller.orders.status', $order), ['status' => 'delivered'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertDatabaseMissing('shipments', ['order_id' => $order->id]);
    }

    public function test_seller_can_manage_delivery_statuses_after_a_prior_rider_assignment(): void
    {
        [$seller, $order, $product] = $this->createSellerOrder('shipped');
        $rider = User::create([
            'name' => 'Assigned Rider',
            'email' => 'assigned-rider@example.com',
            'password' => bcrypt('password123'),
            'role' => 'driver',
        ]);
        DriverApplication::create([
            'user_id' => $rider->id,
            'license_serial_number' => 'LIC-VEHICLE-2001',
            'vehicle_type' => 'four_wheeled',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'driver_id' => $rider->id,
            'tracking_number' => 'TRACK-2001',
            'status' => 'in_transit',
            'driver_commission_distance_km' => '12.345',
            'driver_commission_rate_per_km' => '10.00',
            'driver_commission_amount' => '123.45',
        ]);

        $this->actingAs($seller)
            ->get(route('seller.orders.detail', $order))
            ->assertOk()
            ->assertSee('Seller-managed status')
            ->assertSee('Assigned Rider')
            ->assertSee('data-order-items-mobile', false)
            ->assertSee('data-order-items-table', false)
            ->assertSee('aria-labelledby="shipping-heading"', false)
            ->assertSee('aria-labelledby="shipment-heading"', false)
            ->assertSee('Sellers manage every order status from preparation through delivery')
            ->assertSee('value="out_for_delivery"', false)
            ->assertSee('value="Four-wheeled"', false)
            ->assertSee('Update status and notify customer');

        $this->actingAs($seller)
            ->patch(route('seller.orders.status', $order), ['status' => 'out_for_delivery'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('out_for_delivery', $order->fresh()->status);
        $this->assertSame('out_for_delivery', $shipment->fresh()->status);
        $this->assertSame('Four-wheeled', $shipment->fresh()->carrier);
        $this->assertSame('TRACK-2001', $shipment->fresh()->tracking_number);
        $this->assertSame(8, $product->fresh()->stock);

        $this->actingAs($seller)
            ->patch(route('seller.orders.status', $order), ['status' => 'delivered'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertSame('delivered', $shipment->fresh()->status);
        $this->assertNotNull($shipment->fresh()->driver_commission_earned_at);
        $this->assertSame(8, $product->fresh()->stock);
        $this->actingAs($seller)
            ->get(route('seller.orders.detail', $order))
            ->assertOk()
            ->assertDontSee('name="status"', false);
    }

    public function test_rider_delivery_updates_change_only_order_and_shipment_statuses(): void
    {
        [$seller, $order, $product] = $this->createSellerOrder('shipped');
        $order->update(['latitude' => 13.1631, 'longitude' => 121.2882]);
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
            ->assertDontSee('google.com/maps/dir/?api=1&destination=', false);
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

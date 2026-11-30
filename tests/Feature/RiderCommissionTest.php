<?php

namespace Tests\Feature;

use App\Models\DriverApplication;
use App\Models\Category;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RiderCommissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_application_saves_the_selected_vehicle_type(): void
    {
        Storage::fake('public');
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($driver)
            ->post(route('driver.application.submit'), [
                'license_serial_number' => 'LIC-VEHICLE-2001',
                'vehicle_type' => 'two_wheeled',
                'license_photo' => UploadedFile::fake()->image('license.jpg'),
                'or_photo' => UploadedFile::fake()->image('or.jpg'),
                'cr_photo' => UploadedFile::fake()->image('cr.jpg'),
            ])
            ->assertRedirect(route('driver.dashboard'));

        $this->assertDatabaseHas('driver_applications', [
            'user_id' => $driver->id,
            'vehicle_type' => 'two_wheeled',
        ]);

        $application = $driver->driverApplications()->latest()->firstOrFail();
        $this->actingAs($driver)
            ->patch(route('driver.profile.update'), [
                'name' => $driver->name,
                'email' => $driver->email,
                'license_serial_number' => $application->license_serial_number,
                'vehicle_type' => 'four_wheeled',
            ])
            ->assertRedirect(route('driver.profile'));

        $this->assertSame('four_wheeled', $application->fresh()->vehicle_type);
    }

    public function test_commission_is_ten_percent_of_item_subtotal_and_excludes_shipping(): void
    {
        [$driver, $shipment] = $this->createActiveDelivery();
        $shipment->order->update([
            'subtotal' => 60,
            'shipping' => 25,
            'total' => 85,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($driver)
            ->patch(route('driver.shipments.update', $shipment), [
                'status' => 'out_for_delivery',
                'latitude' => 14.5995,
                'longitude' => 120.9842,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $shipment->refresh();
        $this->assertSame('60.00', $shipment->driver_commission_basis_amount);
        $this->assertSame('10.00', $shipment->driver_commission_rate_percent);
        $this->assertSame('order_subtotal_percentage', $shipment->driver_commission_distance_source);
        $this->assertSame('6.00', $shipment->driver_commission_amount);
        $this->assertNull($shipment->driver_commission_distance_km);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'seller_commission' => '10',
                'rider_commission_rate_percent' => '20.00',
            ])
            ->assertSessionHas('success');

        $this->actingAs($driver)
            ->patch(route('driver.shipments.update', $shipment), [
                'status' => 'delivered',
                'latitude' => 14.5900,
                'longitude' => 120.9700,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $shipment->refresh();
        $this->assertSame('60.00', $shipment->driver_commission_basis_amount);
        $this->assertSame('10.00', $shipment->driver_commission_rate_percent);
        $this->assertSame('6.00', $shipment->driver_commission_amount);
        $this->assertNotNull($shipment->driver_commission_earned_at);
        $this->assertNull($shipment->driver_commission_paid_at);

        [$nextDriver, $nextShipment] = $this->createActiveDelivery();
        $this->actingAs($nextDriver)
            ->patch(route('driver.shipments.update', $nextShipment), [
                'status' => 'out_for_delivery',
                'latitude' => 14.5995,
                'longitude' => 120.9842,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('20.00', $nextShipment->fresh()->driver_commission_rate_percent);
        $this->assertSame('20.00', $nextShipment->fresh()->driver_commission_amount);
    }

    public function test_delivery_commission_does_not_depend_on_customer_gps_coordinates(): void
    {
        [$driver, $shipment] = $this->createActiveDelivery();
        $shipment->order->update(['latitude' => null, 'longitude' => null]);

        $this->actingAs($driver)
            ->patch(route('driver.shipments.update', $shipment), [
                'status' => 'delivered',
                'latitude' => 14.5995,
                'longitude' => 120.9842,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('delivered', $shipment->fresh()->status);
        $this->assertSame('10.00', $shipment->fresh()->driver_commission_amount);
    }

    public function test_rider_can_capture_commission_from_gps_without_changing_seller_managed_status(): void
    {
        [$driver, $shipment] = $this->createActiveDelivery();
        $shipment->order->update(['subtotal' => 60, 'shipping' => 25, 'total' => 85]);
        $shipment->update(['status' => 'ready_for_pickup']);
        $shipment->order->update(['status' => 'ready_for_pickup']);

        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Share current location', false)
            ->assertSee('10.00% of the item subtotal');

        $this->postJson(route('driver.shipments.location', $shipment), [
            'latitude' => 14.5995,
            'longitude' => 120.9842,
        ])
            ->assertOk()
            ->assertJsonPath('commission_basis_amount', '60.00')
            ->assertJsonPath('commission_rate_percent', '10.00')
            ->assertJsonPath('commission_amount', '6.00')
            ->assertJsonPath('commission_error', null);

        $this->assertSame('ready_for_pickup', $shipment->fresh()->status);
        $this->assertSame('ready_for_pickup', $shipment->order->fresh()->status);
        $this->assertSame('6.00', $shipment->fresh()->driver_commission_amount);
        $this->assertEquals(14.5995, (float) $shipment->order->fresh()->driver_latitude);
    }

    public function test_admin_can_record_a_rider_commission_transfer_once(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'status' => 'delivered',
            'driver_commission_distance_km' => '12.345',
            'driver_commission_rate_per_km' => '10.00',
            'driver_commission_amount' => '123.45',
            'driver_commission_earned_at' => now(),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.financial.driver-commissions.pay', $shipment), [
                'reference' => 'TRANSFER-123',
            ])
            ->assertRedirect(route('admin.financial.index') . '#driver-commissions')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'driver_commission_paid_by' => $admin->id,
            'driver_commission_payment_reference' => 'TRANSFER-123',
        ]);
        $this->assertNotNull($shipment->fresh()->driver_commission_paid_at);

        $this->actingAs($admin)
            ->from(route('admin.financial.index'))
            ->patch(route('admin.financial.driver-commissions.pay', $shipment))
            ->assertSessionHasErrors('commission');
    }

    public function test_rider_income_page_separates_delivered_sales_from_commission_and_payouts(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $customer = User::factory()->create(['role' => 'customer']);
        $pendingOrder = $this->createOrder($customer);
        $paidOrder = $this->createOrder($customer);
        $paidOrder->update(['order_number' => 'RIDER-PAID-' . uniqid(), 'subtotal' => 50]);

        Shipment::create([
            'order_id' => $pendingOrder->id,
            'driver_id' => $driver->id,
            'status' => 'delivered',
            'driver_commission_distance_km' => '10.000',
            'driver_commission_rate_per_km' => '10.00',
            'driver_commission_amount' => '100.00',
            'driver_commission_earned_at' => now(),
        ]);
        Shipment::create([
            'order_id' => $paidOrder->id,
            'driver_id' => $driver->id,
            'status' => 'completed',
            'driver_commission_distance_km' => '5.000',
            'driver_commission_rate_per_km' => '10.00',
            'driver_commission_amount' => '50.00',
            'driver_commission_earned_at' => now()->subMonth(),
            'driver_commission_paid_at' => now(),
        ]);

        $this->actingAs($driver)
            ->get(route('driver.income'))
            ->assertOk()
            ->assertSee('Delivered sales volume')
            ->assertSee('₱150.00')
            ->assertSee('Commission earned')
            ->assertSee('₱150.00')
            ->assertSee('Pending payout')
            ->assertSee('₱100.00')
            ->assertSee('Paid out')
            ->assertSee('RIDER-PAID-');
    }

    public function test_riders_can_see_and_accept_seller_marked_ready_in_house_orders(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'driver_available' => true]);
        DriverApplication::create([
            'user_id' => $driver->id,
            'license_serial_number' => 'LIC-RIDER-PREVIEW',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Private Customer']);
        $order = $this->createOrder($customer);
        $order->update([
            'status' => 'ready_for_pickup',
            'shipping_method' => Order::SHIPPING_METHOD_IN_HOUSE_RIDER,
            'order_number' => 'RIDER-PREVIEW-' . uniqid(),
            'street_address' => '42 Private Street',
            'city' => 'Sample City',
            'province' => 'Sample Province',
            'subtotal' => 250,
        ]);
        $category = Category::create(['name' => 'Rider Preview', 'slug' => 'rider-preview-' . uniqid()]);
        $product = Product::create([
            'name' => 'Preview Mangoes',
            'price' => 125,
            'unit' => 'kg',
            'stock' => 10,
            'description' => 'Fresh mangoes',
            'category_id' => $category->id,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 125,
            'subtotal' => 250,
        ]);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'status' => 'ready_for_pickup',
        ]);

        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Unassigned In-House Rider deliveries appear here after the seller starts shipping.')
            ->assertSee('Preview Mangoes')
            ->assertSee('Accept order')
            ->assertSee('&#8369;250.00', false)
            ->assertDontSee('Private Customer')
            ->assertDontSee('42 Private Street');

        $this->actingAs($driver)
            ->post(route('driver.shipments.claim', $shipment))
            ->assertRedirect()
            ->assertSessionHas('success', 'Delivery accepted. The seller will continue to manage delivery status updates.');

        $this->assertSame($driver->id, $shipment->fresh()->driver_id);
        $this->assertSame('ready_for_pickup', $shipment->fresh()->status);
        $this->assertSame('ready_for_pickup', $order->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'order_update',
            'order_id' => $order->id,
            'title' => 'Rider assigned',
        ]);
        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Delivery accepted. The seller will update the delivery status.');
    }

    public function test_riders_cannot_claim_local_van_or_farm_pickup_shipments(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'driver_available' => true]);
        DriverApplication::create([
            'user_id' => $driver->id,
            'license_serial_number' => 'LIC-RIDER-FULFILLMENT',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);
        $customer = User::factory()->create(['role' => 'customer']);

        foreach ([Order::SHIPPING_METHOD_LOCAL_VAN, Order::SHIPPING_METHOD_FARM_PICKUP] as $method) {
            $order = $this->createOrder($customer);
            $order->update([
                'shipping_method' => $method,
                'status' => 'ready_for_pickup',
            ]);
            $shipment = Shipment::create([
                'order_id' => $order->id,
                'status' => 'ready_for_pickup',
            ]);

            $this->actingAs($driver)
                ->post(route('driver.shipments.claim', $shipment))
                ->assertSessionHas('error', 'This delivery is no longer available.');

            $this->assertNull($shipment->fresh()->driver_id);
            $this->assertSame('ready_for_pickup', $shipment->fresh()->status);
        }
    }

    public function test_offline_riders_can_accept_a_ready_delivery(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'driver_available' => false]);
        DriverApplication::create([
            'user_id' => $driver->id,
            'license_serial_number' => 'LIC-RIDER-OFFLINE',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        $order->update([
            'shipping_method' => Order::SHIPPING_METHOD_IN_HOUSE_RIDER,
            'status' => 'ready_for_pickup',
        ]);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'status' => 'ready_for_pickup',
        ]);

        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Accept order')
            ->assertDontSee('Go online to accept')
            ->assertSee($order->order_number);

        $this->post(route('driver.shipments.claim', $shipment))
            ->assertSessionHas('success', 'Delivery accepted. The seller will continue to manage delivery status updates.');

        $this->assertSame($driver->id, $shipment->fresh()->driver_id);
    }

    public function test_rider_can_view_full_order_details_after_an_assigned_delivery_is_completed(): void
    {
        $rider = User::factory()->create(['role' => 'driver']);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        $order->update([
            'order_number' => 'RIDER-HISTORY-' . uniqid(),
            'status' => 'delivered',
            'full_name' => 'History Customer',
            'phone' => '09123456789',
            'street_address' => '42 History Street',
            'barangay' => 'Poblacion',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'subtotal' => 150,
            'shipping' => 25,
            'total' => 175,
        ]);
        $product = Product::create([
            'name' => 'History Mangoes',
            'price' => 50,
            'stock' => 3,
            'description' => 'Fresh mangoes',
            'category_id' => Category::create([
                'name' => 'History Produce',
                'slug' => 'history-produce-' . uniqid(),
            ])->id,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 3,
            'price' => 50,
            'subtotal' => 150,
        ]);
        Shipment::create([
            'order_id' => $order->id,
            'driver_id' => $rider->id,
            'status' => 'delivered',
        ]);

        $this->actingAs($rider)
            ->get(route('driver.history'))
            ->assertOk()
            ->assertSee('View full order details')
            ->assertSee('History Customer')
            ->assertSee('09123456789')
            ->assertSee('42 History Street')
            ->assertSee('History Mangoes')
            ->assertSee('&#8369;150.00', false)
            ->assertSee('&#8369;175.00', false);

        $otherRider = User::factory()->create(['role' => 'driver']);
        $this->actingAs($otherRider)
            ->get(route('driver.history'))
            ->assertOk()
            ->assertDontSee('History Customer')
            ->assertDontSee('42 History Street')
            ->assertDontSee('History Mangoes');
    }

    public function test_riders_can_accept_an_unassigned_in_house_delivery_after_seller_marks_it_out_for_delivery(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'driver_available' => true]);
        DriverApplication::create([
            'user_id' => $driver->id,
            'license_serial_number' => 'LIC-RIDER-OUT-FOR-DELIVERY',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        $order->update([
            'shipping_method' => Order::SHIPPING_METHOD_IN_HOUSE_RIDER,
            'status' => 'out_for_delivery',
        ]);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'status' => 'out_for_delivery',
        ]);

        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('out for delivery');

        $this->post(route('driver.shipments.claim', $shipment))
            ->assertSessionHas('success', 'Delivery accepted. The seller will continue to manage delivery status updates.');

        $this->assertSame($driver->id, $shipment->fresh()->driver_id);
        $this->assertSame('out_for_delivery', $shipment->fresh()->status);
    }

    private function createActiveDelivery(): array
    {
        $driver = User::factory()->create(['role' => 'driver']);
        DriverApplication::create([
            'user_id' => $driver->id,
            'license_serial_number' => 'LIC-RIDER-COMMISSION',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'status' => 'in_transit',
        ]);

        return [$driver, $shipment];
    }

    private function createOrder(User $customer): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'order_number' => 'RIDER-COMMISSION-' . uniqid(),
            'status' => 'in_transit',
            'full_name' => $customer->name,
            'phone' => '09123456789',
            'street_address' => '1 Main Street',
            'barangay' => 'Central',
            'city' => 'Test City',
            'province' => 'Test Province',
            'postal_code' => '1000',
            'latitude' => 14.6042,
            'longitude' => 120.9822,
            'subtotal' => 100,
            'shipping' => 0,
            'total' => 100,
        ]);
    }
}

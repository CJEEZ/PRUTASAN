<?php

namespace Tests\Feature;

use App\Models\DriverApplication;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DriverPerformanceMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_dashboard_shows_performance_metrics_from_shipments(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        DriverApplication::create([
            'user_id' => $driver->id,
            'license_serial_number' => 'LIC-METRICS-1',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $this->createShipment($customer, 'METRICS-DONE-CURRENT', $driver, 'delivered', now());
        $this->createShipment($customer, 'METRICS-DONE-OLD', $driver, 'completed', now()->startOfMonth()->subDay());
        $this->createShipment($customer, 'METRICS-ACTIVE', $driver, 'in_transit', now());

        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('data-testid="driver-completed-deliveries-value" class="mt-1 text-xl font-bold text-emerald-900">2</p>', false)
            ->assertSee('data-testid="driver-active-deliveries-value" class="mt-1 text-xl font-bold text-blue-900">1</p>', false)
            ->assertSee('data-testid="driver-monthly-deliveries-value" class="mt-1 text-xl font-bold text-orange-900">1</p>', false)
            ->assertSee('data-testid="driver-completed-deliveries"', false)
            ->assertSee('data-testid="driver-active-deliveries"', false)
            ->assertSee('data-testid="driver-monthly-deliveries"', false);

    }

    private function createShipment(User $customer, string $orderNumber, User $driver, string $status, $updatedAt): Shipment
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => $orderNumber,
            'status' => in_array($status, ['delivered', 'completed'], true) ? 'delivered' : 'shipped',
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

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'status' => $status,
            'created_at' => $updatedAt,
            'updated_at' => $updatedAt,
        ]);

        DB::table('shipments')->where('id', $shipment->id)->update([
            'created_at' => $updatedAt,
            'updated_at' => $updatedAt,
        ]);

        return $shipment;
    }
}

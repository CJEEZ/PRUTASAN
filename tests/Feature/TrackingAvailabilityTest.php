<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\DriverApplication;
use App\Models\Shipment;
use App\Models\User;
use App\Events\RiderLocationUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TrackingAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.mapbox.public_access_token' => null]);
    }

    public function test_tracking_is_unavailable_until_the_rider_shares_a_location(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([
                ['lat' => '13.1631', 'lon' => '121.2882'],
            ]),
        ]);

        $user = User::create([
            'name' => 'Test Customer',
            'email' => 'tracking@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'TRACK-1001',
            'status' => 'shipped',
            'full_name' => 'Test Customer',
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

        $this->actingAs($user)
            ->get(route('tracking.show', $order))
            ->assertRedirect(route('profile.show'));

        $this->actingAs($user)
            ->getJson(route('tracking.getTrackingData', $order))
            ->assertForbidden()
            ->assertJsonPath('error', 'Live tracking will be available after the rider shares their location.');

        $order->update([
            'driver_latitude' => 14.5995,
            'driver_longitude' => 120.9842,
            'driver_location_updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('tracking.show', $order))
            ->assertOk()
            ->assertSee('Order Tracking')
            ->assertSee('id="liveTrackingMap"', false)
            ->assertSee('relative isolate z-0 order-1 min-w-0 rounded-xl', false)
            ->assertSee('h-[clamp(18rem,52vh,34rem)]', false)
            ->assertSee('sm:h-[clamp(24rem,60vh,38rem)]', false)
            ->assertSee('aria-label="Live map showing the rider and delivery destination"', false)
            ->assertSee('lg:order-2 lg:col-span-4 lg:col-start-9', false)
            ->assertDontSee('lg:sticky', false)
            ->assertSee('lg:col-span-8 lg:grid-cols-3', false)
            ->assertSee('lg:grid-cols-12', false)
            ->assertSee('lg:h-[clamp(20rem,55vh,36rem)]', false)
            ->assertSee('new ResizeObserver(refreshMapLayout)', false)
            ->assertSee('L_liveMap.invalidateSize({ pan: false })', false)
            ->assertSee('data-tracking-event', false)
            ->assertSee('absolute left-7 top-0 bottom-0', false)
            ->assertSee('flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center', false)
            ->assertDontSee('id="trackingMap"', false)
            ->assertSee('Get delivery directions')
            ->assertSee('destination=13.1631%2C121.2882', false)
            ->assertSee('initLeafletFallback')
            ->assertSee('function createLeafletRiderIcon()', false)
            ->assertSee("title: 'Rider location'", false)
            ->assertSee("const isRiderMarker = title === 'Driver Location'", false)
            ->assertSee('function updateLeafletTrackingLine()', false)
            ->assertSee('L_trackingLine = L.polyline(points', false)
            ->assertSee("gestureHandling: 'cooperative'", false)
            ->assertSee('L.map(liveEl, { scrollWheelZoom: false })', false)
            ->assertDontSee('maps.googleapis.com/maps/api/js');

        $this->assertSame(13.1631, (float) $order->fresh()->latitude);
        $this->assertSame(121.2882, (float) $order->fresh()->longitude);

        $this->actingAs($user)
            ->getJson(route('tracking.getTrackingData', $order))
            ->assertOk()
            ->assertJsonPath('driver_latitude', 14.5995)
            ->assertJsonPath('customer_latitude', 13.1631)
            ->assertJsonPath('customer_longitude', 121.2882);
    }

    public function test_public_tracking_does_not_start_a_tracking_session_before_a_rider_location_exists(): void
    {
        $user = User::create([
            'name' => 'Test Customer',
            'email' => 'public-tracking@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        Order::create([
            'user_id' => $user->id,
            'order_number' => 'TRACK-1002',
            'status' => 'shipped',
            'full_name' => 'Test Customer',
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

        $this->post(route('tracking.public'), [
            'order_number' => 'TRACK-1002',
            'postal_code' => '1000',
        ])
            ->assertRedirect(route('tracking.search'))
            ->assertSessionHas('error', 'Live tracking will be available after the rider shares their location.')
            ->assertSessionMissing('public_tracking_order_id');
    }

    public function test_tracking_map_still_shows_the_rider_when_destination_geocoding_fails(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([]),
        ]);

        $user = User::create([
            'name' => 'Unmapped Destination Customer',
            'email' => 'unmapped-tracking@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'TRACK-1003',
            'status' => 'shipped',
            'full_name' => 'Unmapped Destination Customer',
            'phone' => '09123456789',
            'street_address' => 'Unknown Road',
            'barangay' => 'Unknown',
            'city' => 'Unknown',
            'province' => 'Unknown Province',
            'postal_code' => '0000',
            'driver_latitude' => 14.5995,
            'driver_longitude' => 120.9842,
            'driver_location_updated_at' => now(),
            'subtotal' => 100,
            'shipping' => 0,
            'total' => 100,
        ]);

        $this->actingAs($user)
            ->get(route('tracking.show', $order))
            ->assertOk()
            ->assertSee('id="liveTrackingMap"', false)
            ->assertSee('The delivery destination has not been mapped yet.')
            ->assertSee('const storedRiderLocation = {')
            ->assertSee('lat: 14.5995')
            ->assertSee('lng: 120.9842')
            ->assertSee('destination=Unknown%20Road%2C%20Unknown%2C%20Unknown%2C%20Unknown%20Province%200000%2C%20Philippines', false);
    }

    public function test_rider_location_updates_are_broadcast_to_the_customer_tracking_map(): void
    {
        Event::fake();

        $customer = User::create([
            'name' => 'Tracking Customer',
            'email' => 'live-location-customer@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $driver = User::create([
            'name' => 'Tracking Rider',
            'email' => 'live-location-driver@example.com',
            'password' => bcrypt('password123'),
            'role' => 'driver',
        ]);
        DriverApplication::create([
            'user_id' => $driver->id,
            'license_serial_number' => 'LIC-1001',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'LIVE-1001',
            'status' => 'shipped',
            'full_name' => 'Tracking Customer',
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
            'status' => 'in_transit',
        ]);

        $this->actingAs($driver)
            ->postJson(route('driver.shipments.location', $shipment), [
                'latitude' => 14.5995,
                'longitude' => 120.9842,
            ])
            ->assertOk()
            ->assertJsonStructure(['updated_at']);

        $this->assertSame(14.5995, (float) $order->fresh()->driver_latitude);
        $this->assertSame(120.9842, (float) $order->fresh()->driver_longitude);
        $this->assertNotNull($order->fresh()->driver_location_updated_at);
        Event::assertDispatched(RiderLocationUpdated::class, function (RiderLocationUpdated $event) use ($order): bool {
            return $event->order->is($order)
                && $event->driver_latitude === 14.5995
                && $event->driver_longitude === 120.9842;
        });
    }

    public function test_rider_dashboard_starts_the_route_from_the_last_shared_location(): void
    {
        $driver = User::create([
            'name' => 'Dashboard Rider',
            'email' => 'dashboard-route-rider@example.com',
            'password' => bcrypt('password123'),
            'role' => 'driver',
        ]);
        DriverApplication::create([
            'user_id' => $driver->id,
            'license_serial_number' => 'LIC-1002',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);
        $order = Order::create([
            'user_id' => User::create([
                'name' => 'Route Customer',
                'email' => 'dashboard-route-customer@example.com',
                'password' => bcrypt('password123'),
                'role' => 'customer',
            ])->id,
            'order_number' => 'ROUTE-1001',
            'status' => 'shipped',
            'full_name' => 'Route Customer',
            'phone' => '09123456789',
            'street_address' => '1 Main Street',
            'barangay' => 'Central',
            'city' => 'Test City',
            'province' => 'Test Province',
            'postal_code' => '1000',
            'latitude' => 13.1631,
            'longitude' => 121.2882,
            'driver_latitude' => 14.5995,
            'driver_longitude' => 120.9842,
            'subtotal' => 100,
            'shipping' => 0,
            'total' => 100,
        ]);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'status' => 'in_transit',
        ]);

        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('data-rider-destination-map', false)
            ->assertSee('data-latitude="13.1631"', false)
            ->assertSee('data-longitude="121.2882"', false)
            ->assertSee('data-rider-latitude="14.5995"', false)
            ->assertSee('data-rider-longitude="120.9842"', false)
            ->assertSee('Showing your last shared position. Share an update to refresh it.')
            ->assertSee('function createRiderVehicleIcon()', false)
            ->assertSee("title: 'Your current location'", false)
            ->assertSee('function updateRiderPosition', false)
            ->assertSee('function updateRiderRoute', false)
            ->assertSee('Location will be shared once when you submit an update.')
            ->assertDontSee('navigator.geolocation.watchPosition', false)
            ->assertDontSee('driver.shipments.location', false);
    }

    public function test_rider_dashboard_geocodes_customer_address_for_the_destination_route(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request['q'], 'Unknown Road')) {
                return Http::response([]);
            }

            return Http::response([
                ['lat' => '13.1631', 'lon' => '121.2882'],
            ]);
        });

        $driver = User::create([
            'name' => 'Address Route Rider',
            'email' => 'address-route-rider@example.com',
            'password' => bcrypt('password123'),
            'role' => 'driver',
        ]);
        DriverApplication::create([
            'user_id' => $driver->id,
            'license_serial_number' => 'LIC-1003',
            'license_photo_path' => 'license.jpg',
            'or_photo_path' => 'or.jpg',
            'cr_photo_path' => 'cr.jpg',
            'status' => 'approved',
        ]);
        $customer = User::create([
            'name' => 'Address Route Customer',
            'email' => 'address-route-customer@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ROUTE-1002',
            'status' => 'shipped',
            'full_name' => $customer->name,
            'phone' => '09123456789',
            'street_address' => 'Unknown Road',
            'barangay' => 'Poblacion',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'driver_latitude' => 14.5995,
            'driver_longitude' => 120.9842,
            'subtotal' => 100,
            'shipping' => 0,
            'total' => 100,
        ]);
        Shipment::create([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'status' => 'in_transit',
        ]);

        $this->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('data-latitude="13.1631"', false)
            ->assertSee('data-longitude="121.2882"', false)
            ->assertSee('data-rider-latitude="14.5995"', false)
            ->assertSee('data-rider-longitude="120.9842"', false);

        $this->assertSame(13.1631, (float) $order->fresh()->latitude);
        $this->assertSame(121.2882, (float) $order->fresh()->longitude);
        Http::assertSentCount(2);
    }
}

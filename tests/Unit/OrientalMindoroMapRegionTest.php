<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Services\GeocodingService;
use App\Services\OrientalMindoroLocationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrientalMindoroMapRegionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['cache.default' => 'array']);
        Cache::flush();
        config(['services.mapbox.public_access_token' => null]);
    }

    public function test_geocoding_is_limited_to_oriental_mindoro(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([
                ['lat' => '13.1631', 'lon' => '121.2882'],
            ]),
        ]);

        $coordinates = app(GeocodingService::class)->geocode('Poblacion, Victoria, Oriental Mindoro, Philippines');

        $this->assertSame([
            'latitude' => 13.1631,
            'longitude' => 121.2882,
        ], $coordinates);

        Http::assertSent(fn ($request): bool => $request['countrycodes'] === 'ph'
            && $request['bounded'] === 1
            && $request['viewbox'] === '120.8006707,13.5808426,121.6971031,12.1092496');
    }

    public function test_geocoding_rejects_coordinates_outside_oriental_mindoro(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([
                ['lat' => '14.4992049', 'lon' => '121.0498536'],
            ]),
        ]);

        $coordinates = app(GeocodingService::class)->geocode('Upper Bicutan, Taguig City, Philippines');

        $this->assertNull($coordinates);
    }

    public function test_existing_order_coordinates_outside_the_region_are_regeocoded(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([
                ['lat' => '13.1631', 'lon' => '121.2882'],
            ]),
        ]);

        $order = new class extends Order
        {
            public bool $coordinatesUpdated = false;

            public function update(array $attributes = [], array $options = []): bool
            {
                $this->forceFill($attributes);
                $this->coordinatesUpdated = true;

                return true;
            }
        };
        $order->forceFill([
            'street_address' => 'Poblacion',
            'barangay' => 'Poblacion',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'latitude' => 14.4992049,
            'longitude' => 121.0498536,
        ]);

        $this->assertTrue(app(GeocodingService::class)->populateOrderCoordinates($order));
        $this->assertTrue($order->coordinatesUpdated);
        $this->assertSame(13.1631, (float) $order->latitude);
        $this->assertSame(121.2882, (float) $order->longitude);
    }

    public function test_map_region_accepts_only_coordinates_within_its_bounds(): void
    {
        $locations = app(OrientalMindoroLocationService::class);

        $this->assertTrue($locations->containsCoordinates(13.1631, 121.2882));
        $this->assertFalse($locations->containsCoordinates(14.4992049, 121.0498536));
        $this->assertFalse($locations->containsCoordinates(null, null));
    }
}

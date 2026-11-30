<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\GeocodingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class GeocodingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.mapbox.public_access_token' => null]);
    }

    public function test_checkout_address_suggestions_fill_normalized_address_parts_and_coordinates(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([
                [
                    'lat' => '13.1631',
                    'lon' => '121.2882',
                    'display_name' => 'Poblacion, Victoria, Oriental Mindoro, Philippines',
                    'address' => [
                        'house_number' => '12',
                        'road' => 'Rizal Street',
                        'suburb' => 'Poblacion',
                        'municipality' => 'Victoria',
                        'state' => 'Oriental Mindoro',
                        'postcode' => '5205',
                    ],
                ],
            ]),
        ]);

        $user = User::create([
            'name' => 'Address Suggestion Customer',
            'email' => 'address-suggestions@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        $this->actingAs($user)
            ->getJson(route('checkout.address-suggestions', ['q' => 'Victoria, Oriental Mindoro, Philippines']))
            ->assertOk()
            ->assertJsonPath('suggestions.0.display_name', 'Poblacion, Victoria, Oriental Mindoro, Philippines')
            ->assertJsonPath('suggestions.0.street_address', '12 Rizal Street')
            ->assertJsonPath('suggestions.0.barangay', 'Poblacion')
            ->assertJsonPath('suggestions.0.city', 'Victoria')
            ->assertJsonPath('suggestions.0.province', 'Oriental Mindoro')
            ->assertJsonPath('suggestions.0.postal_code', '5205')
            ->assertJsonPath('suggestions.0.latitude', 13.1631)
            ->assertJsonPath('suggestions.0.longitude', 121.2882);

        Http::assertSent(fn ($request): bool => $request['countrycodes'] === 'ph'
            && $request['addressdetails'] === 1
            && $request['limit'] === 5);
    }

    public function test_postal_code_1633_fills_upper_bicutan_instead_of_geocoder_mislabel(): void
    {
        Http::fake();

        $user = User::create([
            'name' => 'Postal Code Customer',
            'email' => 'postal-code@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        $this->actingAs($user)
            ->getJson(route('checkout.postal-code', ['postal_code' => '1633']))
            ->assertOk()
            ->assertJsonPath('locations.0.barangay', 'Upper Bicutan')
            ->assertJsonPath('locations.0.city', 'Taguig City')
            ->assertJsonPath('locations.0.province', 'Metro Manila')
            ->assertJsonPath('locations.0.postal_code', '1633')
            ->assertJsonPath('locations.0.latitude', 14.4992049)
            ->assertJsonPath('locations.0.longitude', 121.0498536);

        Http::assertNothingSent();
    }

    public function test_geocodes_philippine_address_and_saves_order_coordinates(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([
                ['lat' => '13.1631', 'lon' => '121.2882'],
            ]),
        ]);

        $user = User::create([
            'name' => 'Geocoding Customer',
            'email' => 'geocoding@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'GEOCODE-1001',
            'status' => 'shipped',
            'full_name' => $user->name,
            'phone' => '09123456789',
            'street_address' => 'Poblacion',
            'barangay' => 'Poblacion',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'subtotal' => 100,
            'shipping' => 0,
            'total' => 100,
        ]);

        $this->assertTrue(app(GeocodingService::class)->populateOrderCoordinates($order));

        $this->assertSame(13.1631, (float) $order->fresh()->latitude);
        $this->assertSame(121.2882, (float) $order->fresh()->longitude);
        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'nominatim.openstreetmap.org/search')
                && $request['countrycodes'] === 'ph'
                && str_contains($request['q'], 'Oriental Mindoro')
                && str_contains($request['q'], 'Philippines');
        });
    }

    public function test_unmatched_address_does_not_save_fake_coordinates(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([]),
        ]);

        $user = User::create([
            'name' => 'Unmapped Customer',
            'email' => 'unmapped@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'GEOCODE-1002',
            'status' => 'shipped',
            'full_name' => $user->name,
            'phone' => '09123456789',
            'street_address' => 'Unknown Place',
            'barangay' => 'Unknown',
            'city' => 'Unknown',
            'province' => 'Unknown',
            'postal_code' => '0000',
            'subtotal' => 100,
            'shipping' => 0,
            'total' => 100,
        ]);

        $geocoding = app(GeocodingService::class);
        $this->assertFalse($geocoding->populateOrderCoordinates($order));
        $this->assertNull($geocoding->geocode('Unknown Place, Unknown, Unknown, Unknown, 0000, Philippines'));
        $this->assertNull($order->fresh()->latitude);
        $this->assertNull($order->fresh()->longitude);
        Http::assertSentCount(3);
    }

    public function test_order_geocoding_falls_back_to_barangay_and_city_address(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request['q'], 'Unknown Street')) {
                return Http::response([]);
            }

            return Http::response([
                ['lat' => '13.1631', 'lon' => '121.2882'],
            ]);
        });

        $user = User::create([
            'name' => 'Fallback Geocoding Customer',
            'email' => 'fallback-geocoding@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'GEOCODE-1003',
            'status' => 'shipped',
            'full_name' => $user->name,
            'phone' => '09123456789',
            'street_address' => 'Unknown Street 123',
            'barangay' => 'Poblacion',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'subtotal' => 100,
            'shipping' => 0,
            'total' => 100,
        ]);

        $this->assertTrue(app(GeocodingService::class)->populateOrderCoordinates($order));
        $this->assertSame(13.1631, (float) $order->fresh()->latitude);
        $this->assertSame(121.2882, (float) $order->fresh()->longitude);
        Http::assertSentCount(2);
    }

    public function test_order_geocoding_uses_mapbox_street_result_when_nominatim_has_no_match(): void
    {
        config(['services.mapbox.public_access_token' => 'pk.test-token']);
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([]),
            'api.mapbox.com/search/geocode/v6/forward*' => Http::response([
                'features' => [[
                    'properties' => ['feature_type' => 'street'],
                    'geometry' => ['coordinates' => [121.2882, 13.1631]],
                ]],
            ]),
        ]);

        $user = User::create([
            'name' => 'Mapbox Geocoding Customer',
            'email' => 'mapbox-geocoding@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'GEOCODE-1004',
            'status' => 'shipped',
            'full_name' => $user->name,
            'phone' => '09123456789',
            'street_address' => 'Rizal Street',
            'barangay' => 'Poblacion',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'subtotal' => 100,
            'shipping' => 0,
            'total' => 100,
        ]);

        $this->assertTrue(app(GeocodingService::class)->populateOrderCoordinates($order));
        $this->assertSame(13.1631, (float) $order->fresh()->latitude);
        $this->assertSame(121.2882, (float) $order->fresh()->longitude);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'api.mapbox.com/search/geocode/v6/forward')
            && $request['types'] === 'address,street'
            && $request['country'] === 'ph');
    }

    public function test_checkout_geocodes_the_address_when_coordinates_are_not_provided(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([
                ['lat' => '13.1631', 'lon' => '121.2882'],
            ]),
        ]);

        $user = User::create([
            'name' => 'Checkout Customer',
            'email' => 'checkout-geocoding@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $category = Category::create([
            'name' => 'Checkout Produce',
            'slug' => 'checkout-produce',
        ]);
        $product = Product::create([
            'name' => 'Fresh Mango',
            'price' => 100,
            'stock' => 5,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
        ]);
        Session::put('shopping_cart', [$product->id => 1]);

        $this->actingAs($user)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('name="postal_code"', false)
            ->assertSee('name="city"', false)
            ->assertSee('name="barangay"', false)
            ->assertSee('Street / Sitio / Purok')
            ->assertSee('Delivery is currently available only within Oriental Mindoro.');

        $this->actingAs($user)
            ->post(route('checkout.process'), [
                'name' => $user->name,
                'phone' => '09123456789',
                'address' => 'Sitio Poblacion',
                'barangay' => 'Poblacion I',
                'city' => 'Victoria',
                'province' => 'Oriental Mindoro',
                'postal_code' => '5205',
                'payment_method' => 'cod',
            ])
            ->assertRedirect(route('profile.show'));

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(13.1631, (float) $order->latitude);
        $this->assertSame(121.2882, (float) $order->longitude);
        Http::assertSentCount(1);
    }
}

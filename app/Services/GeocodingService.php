<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GeocodingService
{
    /**
     * Return normalized Philippine address suggestions for checkout.
     *
     * @return array<int, array{display_name: string, street_address: string|null, barangay: string|null, city: string|null, province: string|null, postal_code: string|null, latitude: float, longitude: float}>
     */
    public function suggest(string $query): array
    {
        $query = trim(preg_replace('/\s+/', ' ', $query) ?? '');
        if (mb_strlen($query) < 3) {
            return [];
        }

        $cacheKey = 'geocoding:suggestions:ph:' . hash('sha256', Str::lower($query));

        $suggestions = Cache::remember($cacheKey, now()->addDays(7), function () use ($query, $cacheKey): ?array {
            try {
                $response = Http::acceptJson()
                    ->withUserAgent(config('services.geocoding.user_agent'))
                    ->timeout(8)
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'format' => 'jsonv2',
                        'q' => $query,
                        'countrycodes' => 'ph',
                        'addressdetails' => 1,
                        'limit' => 5,
                    ]);
            } catch (ConnectionException $exception) {
                Log::warning('Address suggestion request failed.', [
                    'cache_key' => $cacheKey,
                    'exception' => $exception->getMessage(),
                ]);

                return null;
            }

            if (! $response->successful()) {
                Log::warning('Address suggestion returned an unsuccessful response.', [
                    'cache_key' => $cacheKey,
                    'status' => $response->status(),
                ]);

                return null;
            }

            $results = $response->json();
            if (! is_array($results)) {
                return null;
            }

            return collect($results)
                ->filter(fn ($result) => is_array($result)
                    && is_numeric($result['lat'] ?? null)
                    && is_numeric($result['lon'] ?? null))
                ->map(function (array $result): ?array {
                    $latitude = (float) $result['lat'];
                    $longitude = (float) $result['lon'];
                    if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                        return null;
                    }

                    $address = is_array($result['address'] ?? null) ? $result['address'] : [];
                    $city = $address['city'] ?? $address['town'] ?? $address['municipality'] ?? $address['village'] ?? null;
                    $barangay = $address['suburb']
                        ?? $address['city_district']
                        ?? $address['quarter']
                        ?? $address['neighbourhood']
                        ?? $address['hamlet']
                        ?? null;
                    if ($barangay === null && isset($address['village']) && $address['village'] !== $city) {
                        $barangay = $address['village'];
                    }

                    $street = trim(implode(' ', array_filter([
                        $address['house_number'] ?? null,
                        $address['road'] ?? $address['pedestrian'] ?? $address['residential'] ?? $address['path'] ?? null,
                    ])));

                    return [
                        'display_name' => (string) ($result['display_name'] ?? ''),
                        'street_address' => $street !== '' ? $street : null,
                        'barangay' => $barangay,
                        'city' => $city,
                        'province' => $address['state'] ?? $address['province'] ?? $address['county'] ?? null,
                        'postal_code' => $address['postcode'] ?? null,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        });

        return $suggestions ?? [];
    }

    public function locationsByPostalCode(string $postalCode): array
    {
        $postalCode = preg_replace('/\D/', '', trim($postalCode)) ?? '';
        if (! preg_match('/^[0-9]{4}$/', $postalCode)) {
            return [];
        }

        $suggestions = $this->suggest($postalCode . ', Philippines');
        $locations = [];

        foreach ($suggestions as $suggestion) {
            if (preg_replace('/\D/', '', (string) ($suggestion['postal_code'] ?? '')) !== $postalCode) {
                continue;
            }

            $key = implode('|', [
                $suggestion['barangay'] ?? '',
                $suggestion['city'] ?? '',
                $suggestion['province'] ?? '',
            ]);
            $locations[$key] ??= [
                'barangay' => $suggestion['barangay'],
                'city' => $suggestion['city'],
                'province' => $suggestion['province'],
                'postal_code' => $postalCode,
                'latitude' => $suggestion['latitude'],
                'longitude' => $suggestion['longitude'],
            ];
        }

        return array_values($locations);
    }

    /**
     * Resolve a Philippine address to coordinates, caching repeated lookups.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public function geocode(string $address): ?array
    {
        $address = trim(preg_replace('/\s+/', ' ', $address) ?? '');
        if ($address === '') {
            return null;
        }

        $cacheKey = 'geocoding:ph:' . hash('sha256', Str::lower($address));
        $missKey = $cacheKey . ':unavailable';
        $mapboxMissKey = $cacheKey . ':mapbox-unavailable';
        $mapboxToken = config('services.mapbox.public_access_token');
        if (Cache::has($missKey) && (! $mapboxToken || Cache::has($mapboxMissKey))) {
            return null;
        }

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($address, $cacheKey, $missKey, $mapboxMissKey, $mapboxToken): ?array {
            if (! Cache::has($missKey)) {
                try {
                    $response = Http::acceptJson()
                        ->withUserAgent(config('services.geocoding.user_agent'))
                        ->timeout(8)
                        ->get('https://nominatim.openstreetmap.org/search', [
                            'format' => 'jsonv2',
                            'q' => $address,
                            'countrycodes' => 'ph',
                            'limit' => 1,
                        ]);
                } catch (ConnectionException $exception) {
                    Log::warning('Address geocoding request failed.', [
                        'cache_key' => $cacheKey,
                        'exception' => $exception->getMessage(),
                    ]);

                    Cache::put($missKey, true, now()->addHour());
                    $response = null;
                }

                if ($response?->successful()) {
                    $result = $response->json('0');
                    if (is_array($result) && is_numeric($result['lat'] ?? null) && is_numeric($result['lon'] ?? null)) {
                        $latitude = (float) $result['lat'];
                        $longitude = (float) $result['lon'];
                        if ($latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180) {
                            return [
                                'latitude' => $latitude,
                                'longitude' => $longitude,
                            ];
                        }
                    }

                    Cache::put($missKey, true, now()->addHour());
                } elseif ($response !== null) {
                    Log::warning('Address geocoding returned an unsuccessful response.', [
                        'cache_key' => $cacheKey,
                        'status' => $response->status(),
                    ]);

                    Cache::put($missKey, true, now()->addHour());
                }
            }

            if (! $mapboxToken || Cache::has($mapboxMissKey)) {
                return null;
            }

            return $this->geocodeWithMapbox($address, $cacheKey, $mapboxMissKey, $mapboxToken);
        });
    }

    /**
     * Resolve an address or street with Mapbox when Nominatim has no result.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    private function geocodeWithMapbox(string $address, string $cacheKey, string $missKey, string $token): ?array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(8)
                ->get('https://api.mapbox.com/search/geocode/v6/forward', [
                    'q' => $address,
                    'country' => 'ph',
                    'types' => 'address,street',
                    'limit' => 1,
                    'access_token' => $token,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Mapbox address geocoding request failed.', [
                'cache_key' => $cacheKey,
                'exception' => $exception->getMessage(),
            ]);

            Cache::put($missKey, true, now()->addHour());

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Mapbox address geocoding returned an unsuccessful response.', [
                'cache_key' => $cacheKey,
                'status' => $response->status(),
            ]);

            Cache::put($missKey, true, now()->addHour());

            return null;
        }

        $feature = $response->json('features.0');
        $featureType = is_array($feature) ? ($feature['properties']['feature_type'] ?? null) : null;
        $coordinates = is_array($feature) ? ($feature['geometry']['coordinates'] ?? null) : null;
        if (! in_array($featureType, ['address', 'street'], true)
            || ! is_array($coordinates)
            || ! is_numeric($coordinates[0] ?? null)
            || ! is_numeric($coordinates[1] ?? null)) {
            Cache::put($missKey, true, now()->addHour());

            return null;
        }

        $longitude = (float) $coordinates[0];
        $latitude = (float) $coordinates[1];
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            Cache::put($missKey, true, now()->addHour());

            return null;
        }

        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
        ];
    }

    public function populateOrderCoordinates(Order $order): bool
    {
        if ($order->latitude !== null && $order->longitude !== null) {
            return true;
        }

        $addressParts = array_filter([
            $order->street_address,
            $order->barangay,
            $order->city,
            $order->province,
            $order->postal_code,
            'Philippines',
        ]);
        $address = implode(', ', $addressParts);
        $coordinates = $this->geocode($address);

        if ($coordinates === null && $order->city && $order->province) {
            $fallbackAddresses = [
                implode(', ', array_filter([
                    $order->barangay,
                    $order->city,
                    $order->province,
                    $order->postal_code,
                    'Philippines',
                ])),
                implode(', ', array_filter([
                    $order->city,
                    $order->province,
                    $order->postal_code,
                    'Philippines',
                ])),
            ];

            foreach (array_unique($fallbackAddresses) as $fallbackAddress) {
                if ($fallbackAddress === $address) {
                    continue;
                }

                $coordinates = $this->geocode($fallbackAddress);
                if ($coordinates !== null) {
                    break;
                }
            }
        }

        if ($coordinates === null) {
            return false;
        }

        $order->update($coordinates);

        return true;
    }
}

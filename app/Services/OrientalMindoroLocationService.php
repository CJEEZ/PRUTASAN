<?php

namespace App\Services;

use RuntimeException;

class OrientalMindoroLocationService
{
    private const MAP_BOUNDS = [
        'south' => 12.1092496,
        'west' => 120.8006707,
        'north' => 13.5808426,
        'east' => 121.6971031,
        'center' => [
            'lat' => 13.2,
            'lng' => 121.2,
        ],
    ];

    private array $data;

    public function __construct()
    {
        $json = file_get_contents(database_path('data/oriental-mindoro-locations.json'));
        if ($json === false) {
            throw new RuntimeException('Oriental Mindoro location data could not be read.');
        }

        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($data['municipalities'] ?? null) || ! is_string($data['province'] ?? null)) {
            throw new RuntimeException('Oriental Mindoro location data is invalid.');
        }

        $this->data = $data;
    }

    public function province(): string
    {
        return $this->data['province'];
    }

    public function municipalities(): array
    {
        return array_map(
            fn (array $municipality): array => [
                'code' => $municipality['code'],
                'name' => $municipality['name'],
                'type' => $municipality['type'],
                'postal_code' => $municipality['postal_code'],
            ],
            $this->data['municipalities'],
        );
    }

    public function municipalityByCode(string $code): ?array
    {
        foreach ($this->data['municipalities'] as $municipality) {
            if ($municipality['code'] === $code) {
                return $municipality;
            }
        }

        return null;
    }

    public function municipalityByName(string $name): ?array
    {
        foreach ($this->data['municipalities'] as $municipality) {
            if (mb_strtolower($municipality['name']) === mb_strtolower(trim($name))) {
                return $municipality;
            }
        }

        return null;
    }

    public function municipalityNames(): array
    {
        return array_column($this->data['municipalities'], 'name');
    }

    public function postalCodes(): array
    {
        return array_column($this->data['municipalities'], 'postal_code');
    }

    public function mapBounds(): array
    {
        return self::MAP_BOUNDS;
    }

    public function containsCoordinates(?float $latitude, ?float $longitude): bool
    {
        return $latitude !== null
            && $longitude !== null
            && is_finite($latitude)
            && is_finite($longitude)
            && $latitude >= self::MAP_BOUNDS['south']
            && $latitude <= self::MAP_BOUNDS['north']
            && $longitude >= self::MAP_BOUNDS['west']
            && $longitude <= self::MAP_BOUNDS['east'];
    }
}

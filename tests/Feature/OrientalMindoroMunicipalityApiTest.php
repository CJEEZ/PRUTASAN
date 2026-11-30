<?php

namespace Tests\Feature;

use App\Services\OrientalMindoroLocationService;
use Tests\TestCase;

class OrientalMindoroMunicipalityApiTest extends TestCase
{
    public function test_public_api_returns_oriental_mindoro_municipalities_and_city(): void
    {
        $this->getJson(route('api.locations.oriental-mindoro.municipalities'))
            ->assertOk()
            ->assertJsonPath('province', 'Oriental Mindoro')
            ->assertJsonCount(15, 'municipalities')
            ->assertJsonFragment([
                'name' => 'Victoria',
                'type' => 'municipality',
                'postal_code' => '5205',
            ])
            ->assertJsonFragment([
                'name' => 'Calapan City',
                'type' => 'city',
                'postal_code' => '5200',
            ]);
    }

    public function test_api_returns_barangays_only_for_a_known_oriental_mindoro_municipality(): void
    {
        $this->getJson(route('api.locations.oriental-mindoro.municipalities.barangays', '175215000'))
            ->assertOk()
            ->assertJsonPath('municipality.name', 'Victoria')
            ->assertJsonPath('barangays.0', 'Alcate')
            ->assertSee('Poblacion I');

        $this->getJson(route('api.locations.oriental-mindoro.municipalities.barangays', '000000000'))
            ->assertNotFound();
    }

    public function test_local_location_data_contains_all_barangays_for_validation(): void
    {
        $locations = app(OrientalMindoroLocationService::class);
        $victoria = $locations->municipalityByName('Victoria');

        $this->assertNotNull($victoria);
        $this->assertSame('5205', $victoria['postal_code']);
        $this->assertContains('Poblacion I', $victoria['barangays']);
        $totalBarangays = array_sum(array_map(
            fn (array $municipality): int => count($locations->municipalityByCode($municipality['code'])['barangays']),
            $locations->municipalities(),
        ));

        $this->assertSame(426, $totalBarangays);
    }
}

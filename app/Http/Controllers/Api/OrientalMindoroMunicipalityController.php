<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OrientalMindoroLocationService;
use Illuminate\Http\JsonResponse;

class OrientalMindoroMunicipalityController extends Controller
{
    public function index(OrientalMindoroLocationService $locations): JsonResponse
    {
        return response()->json([
            'province' => $locations->province(),
            'municipalities' => $locations->municipalities(),
        ]);
    }

    public function barangays(string $municipalityCode, OrientalMindoroLocationService $locations): JsonResponse
    {
        $municipality = $locations->municipalityByCode($municipalityCode);
        if ($municipality === null) {
            abort(404);
        }

        return response()->json([
            'province' => $locations->province(),
            'municipality' => [
                'code' => $municipality['code'],
                'name' => $municipality['name'],
            ],
            'barangays' => $municipality['barangays'],
        ]);
    }
}

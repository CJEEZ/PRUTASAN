<?php

use App\Http\Controllers\Api\OrientalMindoroMunicipalityController;
use Illuminate\Support\Facades\Route;

Route::get('/locations/oriental-mindoro/municipalities', [OrientalMindoroMunicipalityController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('api.locations.oriental-mindoro.municipalities');

Route::get('/locations/oriental-mindoro/municipalities/{municipalityCode}/barangays', [OrientalMindoroMunicipalityController::class, 'barangays'])
    ->whereNumber('municipalityCode')
    ->middleware('throttle:60,1')
    ->name('api.locations.oriental-mindoro.municipalities.barangays');

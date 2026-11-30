<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Support\Str;

class TrackingNumberGenerator
{
    public function generate(): string
    {
        do {
            $trackingNumber = 'FEX-' . now()->format('Ymd') . '-' . Str::upper(Str::random(8));
        } while (
            Order::query()->where('tracking_number', $trackingNumber)->exists()
            || Shipment::query()->where('tracking_number', $trackingNumber)->exists()
        );

        return $trackingNumber;
    }
}

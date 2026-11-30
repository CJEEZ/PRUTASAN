<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;

class RiderCommissionRate
{
    private const SETTING_KEY = 'rider_commission_rate_percent';

    public function percentage(): float
    {
        if (! Schema::hasTable('system_settings')) {
            return (float) config('commission.default_rider_rate_percent', 10);
        }

        $value = SystemSetting::query()
            ->where('key', self::SETTING_KEY)
            ->value('value');

        return is_numeric($value)
            ? (float) $value
            : (float) config('commission.default_rider_rate_percent', 10);
    }

    public function savePercentage(float $percentage): void
    {
        SystemSetting::updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => number_format($percentage, 2, '.', '')]
        );
    }

    public function commissionAmount(string|int|float $merchandiseSubtotal, ?float $percentage = null): string
    {
        $subtotalInCents = (int) round((float) $merchandiseSubtotal * 100, 0, PHP_ROUND_HALF_UP);
        $commissionInCents = (int) round(
            $subtotalInCents * (($percentage ?? $this->percentage()) / 100),
            0,
            PHP_ROUND_HALF_UP
        );

        return number_format($commissionInCents / 100, 2, '.', '');
    }
}

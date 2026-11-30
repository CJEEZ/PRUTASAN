<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;

class CommissionRate
{
    private const SETTING_KEY = 'seller_commission';

    public function percentage(): float
    {
        if (! Schema::hasTable('system_settings')) {
            return (float) config('commission.default_seller_rate', 10);
        }

        $value = SystemSetting::query()
            ->where('key', self::SETTING_KEY)
            ->value('value');

        return is_numeric($value)
            ? (float) $value
            : (float) config('commission.default_seller_rate', 10);
    }

    public function savePercentage(float $percentage): void
    {
        SystemSetting::updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => number_format($percentage, 2, '.', '')]
        );
    }

    public function commissionAmount(string|int|float $subtotal, ?float $percentage = null): string
    {
        $subtotalCents = (int) round((float) $subtotal * 100);
        $commissionCents = (int) round(
            $subtotalCents * (($percentage ?? $this->percentage()) / 100),
            0,
            PHP_ROUND_HALF_UP
        );

        return number_format($commissionCents / 100, 2, '.', '');
    }
}

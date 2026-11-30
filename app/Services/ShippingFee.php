<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;

class ShippingFee
{
    private const SETTING_KEY = 'shipping_fee';

    public function amount(): float
    {
        if (! Schema::hasTable('system_settings')) {
            return (float) config('shipping.default_fee', 50);
        }

        $value = SystemSetting::query()
            ->where('key', self::SETTING_KEY)
            ->value('value');

        return is_numeric($value)
            ? (float) $value
            : (float) config('shipping.default_fee', 50);
    }

    public function saveAmount(float $amount): void
    {
        SystemSetting::updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => number_format($amount, 2, '.', '')]
        );
    }
}

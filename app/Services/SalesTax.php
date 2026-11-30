<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;

class SalesTax
{
    private const RATE_SETTING_KEY = 'customer_tax_rate';
    private const SHIPPING_SETTING_KEY = 'tax_shipping';

    public function percentage(): float
    {
        if (! Schema::hasTable('system_settings')) {
            return (float) config('tax.default_customer_rate', 2);
        }

        $value = SystemSetting::query()
            ->where('key', self::RATE_SETTING_KEY)
            ->value('value');

        return is_numeric($value)
            ? (float) $value
            : (float) config('tax.default_customer_rate', 2);
    }

    public function shippingIsTaxable(): bool
    {
        if (! Schema::hasTable('system_settings')) {
            return (bool) config('tax.shipping_taxable', true);
        }

        $value = SystemSetting::query()
            ->where('key', self::SHIPPING_SETTING_KEY)
            ->value('value');

        return $value === null
            ? (bool) config('tax.shipping_taxable', true)
            : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function savePercentage(float $percentage): void
    {
        SystemSetting::updateOrCreate(
            ['key' => self::RATE_SETTING_KEY],
            ['value' => number_format($percentage, 2, '.', '')]
        );
    }

    public function saveShippingTaxable(bool $taxable): void
    {
        SystemSetting::updateOrCreate(
            ['key' => self::SHIPPING_SETTING_KEY],
            ['value' => $taxable ? '1' : '0']
        );
    }

    public function includedTaxInCents(string|int|float $grossAmount, ?float $percentage = null): int
    {
        $rate = $percentage ?? $this->percentage();
        if ($rate <= 0) {
            return 0;
        }

        $grossCents = (int) round((float) $grossAmount * 100);

        return (int) round(
            $grossCents * ($rate / (100 + $rate)),
            0,
            PHP_ROUND_HALF_UP
        );
    }
}

<?php

namespace App\Services;

use App\Models\AdminCommissionWithdrawal;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Schema;

class PlatformCommissionBalance
{
    public function eligibleCommissionInCents(): int
    {
        if (! Schema::hasTable('order_items') || ! Schema::hasTable('orders')) {
            return 0;
        }

        $commission = OrderItem::whereHas('order', function ($query): void {
            $query->whereIn('status', ['delivered', 'completed'])
                ->where('payment_status', 'paid');
        })->sum('commission_amount');

        return (int) round((float) $commission * 100);
    }

    public function withdrawnInCents(): int
    {
        if (! Schema::hasTable('admin_commission_withdrawals')) {
            return 0;
        }

        return (int) round((float) AdminCommissionWithdrawal::query()
            ->whereIn('status', ['pending', 'paid'])
            ->sum('amount') * 100);
    }

    public function availableInCents(): int
    {
        return max(0, $this->eligibleCommissionInCents() - $this->withdrawnInCents());
    }

    public function commitmentsAreCovered(): bool
    {
        return $this->eligibleCommissionInCents() >= $this->withdrawnInCents();
    }
}

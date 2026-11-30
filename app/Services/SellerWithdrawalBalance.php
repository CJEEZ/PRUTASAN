<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Withdrawal;

class SellerWithdrawalBalance
{
    public function availableInCents(int $sellerId): int
    {
        return max(0, $this->eligibleShareInCents($sellerId) - $this->committedInCents($sellerId));
    }

    public function commitmentsAreCovered(int $sellerId): bool
    {
        return $this->eligibleShareInCents($sellerId) >= $this->committedInCents($sellerId);
    }

    private function eligibleShareInCents(int $sellerId): int
    {
        $eligibleItems = OrderItem::whereHas('product', function ($query) use ($sellerId) {
            $query->where('seller_id', $sellerId);
        })->whereHas('order', function ($query) {
            $query->whereIn('status', ['delivered', 'completed'])
                ->where('payment_status', 'paid');
        });

        $grossSalesCents = (int) round((float) (clone $eligibleItems)->sum('subtotal') * 100);
        $taxCents = (int) round((float) (clone $eligibleItems)->sum('tax_amount') * 100);
        $commissionCents = (int) round((float) (clone $eligibleItems)->sum('commission_amount') * 100);

        return max(0, $grossSalesCents - $taxCents - $commissionCents);
    }

    private function committedInCents(int $sellerId): int
    {
        $committedAmount = Withdrawal::where('seller_id', $sellerId)
            ->whereIn('status', ['pending', 'paid'])
            ->sum('amount');

        return (int) round((float) $committedAmount * 100);
    }
}

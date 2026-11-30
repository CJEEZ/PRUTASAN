<?php

namespace App\Models;

use App\Services\CommissionRate;
use App\Services\SalesTax;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'quantity',
        'price',
        'subtotal',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
    ];

    protected $hidden = [
        'commission_rate',
        'commission_amount',
        'tax_rate',
        'tax_amount',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $orderItem): void {
            $commissionRate = app(CommissionRate::class);
            $salesTax = app(SalesTax::class);
            $order = $orderItem->order;
            $rate = $orderItem->commission_rate === null
                ? (float) ($order?->commission_rate ?? $commissionRate->percentage())
                : (float) $orderItem->commission_rate;
            $taxRate = $order?->tax_rate !== null
                ? (float) $order->tax_rate
                : $salesTax->percentage();
            $taxAmountCents = $salesTax->includedTaxInCents($orderItem->subtotal, $taxRate);

            if ($orderItem->commission_rate === null) {
                $orderItem->commission_rate = number_format($rate, 2, '.', '');
            }

            if ($orderItem->tax_rate === null) {
                $orderItem->tax_rate = number_format($taxRate, 2, '.', '');
            }

            if ($orderItem->tax_amount === null) {
                $orderItem->tax_amount = number_format($taxAmountCents / 100, 2, '.', '');
            }

            if ($orderItem->commission_amount === null) {
                $commissionBaseCents = max(0, (int) round((float) $orderItem->subtotal * 100) - $taxAmountCents);
                $orderItem->commission_amount = $commissionRate->commissionAmount(
                    $commissionBaseCents / 100,
                    $rate
                );
            }
        });
    }

    /**
     * Relationship: An order item belongs to an order.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relationship: An order item belongs to a product.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

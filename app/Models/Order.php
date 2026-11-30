<?php

namespace App\Models;

use App\Services\CommissionRate;
use App\Services\SalesTax;
use App\Services\TrackingNumberGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    public const SHIPPING_METHOD_IN_HOUSE_RIDER = 'in_house_rider';
    public const SHIPPING_METHOD_LOCAL_VAN = 'local_van';
    public const SHIPPING_METHOD_FARM_PICKUP = 'farm_pickup';

    public const SHIPPING_METHODS = [
        self::SHIPPING_METHOD_IN_HOUSE_RIDER => 'In-House Rider',
        self::SHIPPING_METHOD_LOCAL_VAN => 'Local Van',
        self::SHIPPING_METHOD_FARM_PICKUP => 'Farm Pickup',
    ];

    protected $fillable = [
        'user_id',
        'order_number',
        'status',
        'shipping_method',
        'payment_method',
        'payment_status',
        'gcash_reference',
        'payment_confirmed_at',
        'paymongo_checkout_session_id',
        'full_name',
        'phone',
        'sms_notifications_enabled',
        'street_address',
        'barangay',
        'city',
        'province',
        'postal_code',
        'latitude',
        'longitude',
        'driver_latitude',
        'driver_longitude',
        'driver_location_updated_at',
        'subtotal',
        'shipping',
        'total',
        'commission_rate',
        'tax_rate',
        'tax_amount',
        'tax_shipping',
        'tracking_number',
        'tracking_status',
        'current_location',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping' => 'decimal:2',
        'total' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'tax_shipping' => 'boolean',
        'payment_confirmed_at' => 'datetime',
        'driver_location_updated_at' => 'datetime',
        'sms_notifications_enabled' => 'boolean',
    ];

    protected $hidden = [
        'commission_rate',
        'tax_shipping',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            $commissionRate = app(CommissionRate::class);
            $salesTax = app(SalesTax::class);

            $order->commission_rate ??= $commissionRate->percentage();
            $order->tax_rate ??= $salesTax->percentage();
            $order->tax_shipping ??= $salesTax->shippingIsTaxable();
            if (blank($order->tracking_number)) {
                $order->tracking_number = app(TrackingNumberGenerator::class)->generate();
            }

            if ($order->tax_amount === null) {
                $taxRate = (float) $order->tax_rate;
                $taxAmountCents = $salesTax->includedTaxInCents($order->subtotal ?? 0, $taxRate);

                if ($order->tax_shipping) {
                    $taxAmountCents += $salesTax->includedTaxInCents($order->shipping ?? 0, $taxRate);
                }

                $order->tax_amount = number_format($taxAmountCents / 100, 2, '.', '');
            }
        });
    }

    /**
     * Relationship: An order belongs to a user.
     * Use withTrashed so soft-deleted users still display for past orders.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Relationship: An order has many order items.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Relationship: An order may have one shipment record.
     */
    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    /**
     * Relationship: An order has many tracking history records.
     */
    public function trackingHistory(): HasMany
    {
        return $this->hasMany(TrackingHistory::class)->orderBy('timestamp', 'desc');
    }

    /**
     * Check if this order has any items that belong to the given seller.
     */
    public function hasSeller(int $sellerId): bool
    {
        return $this->items()->whereHas('product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->exists();
    }

    public function shippingMethodLabel(): string
    {
        return self::SHIPPING_METHODS[$this->shipping_method] ?? self::SHIPPING_METHODS[self::SHIPPING_METHOD_IN_HOUSE_RIDER];
    }

    public function isFarmPickup(): bool
    {
        return $this->shipping_method === self::SHIPPING_METHOD_FARM_PICKUP;
    }

    public const TRACKABLE_STATUSES = [
        'preparing',
        'ready_for_pickup',
        'shipped',
        'in_transit',
        'out_for_delivery',
        'to_receive',
        'delivered',
        'completed',
    ];

    public const RIDER_STATUSES = [
        'in_transit',
        'out_for_delivery',
        'to_receive',
        'delivered',
        'completed',
    ];

    public function isTrackable(): bool
    {
        if (! in_array($this->status, self::TRACKABLE_STATUSES, true)) {
            return false;
        }

        if ($this->driver_latitude !== null && $this->driver_longitude !== null) {
            return true;
        }

        return $this->trackingHistory()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->exists();
    }

    public function hasRiderHandoff(): bool
    {
        return $this->shipment?->driver_id !== null;
    }

    public function canSellerUpdateStatus(): bool
    {
        return ! in_array($this->status, ['cancelled', 'delivered', 'completed'], true);
    }

    public function sellerVisibleStatus(): string
    {
        return $this->hasRiderHandoff()
            ? ($this->shipment?->status ?? $this->status)
            : $this->status;
    }
}

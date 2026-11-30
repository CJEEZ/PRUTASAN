<?php

namespace App\Models;

use App\Services\TrackingNumberGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $shipment): void {
            $order = $shipment->order ?? Order::find($shipment->order_id);
            if ($order) {
                if (blank($order->tracking_number)) {
                    $order->tracking_number = app(TrackingNumberGenerator::class)->generate();
                    $order->save();
                }

                if (blank($shipment->tracking_number)) {
                    $shipment->tracking_number = $order->tracking_number;
                }
                if (blank($shipment->carrier)) {
                    $shipment->carrier = $order->shippingMethodLabel();
                }
            }

            if (blank($shipment->tracking_number)) {
                $shipment->tracking_number = app(TrackingNumberGenerator::class)->generate();
            }
        });

        static::saved(function (self $shipment): void {
            $order = $shipment->order;
            if ($order && filled($shipment->tracking_number) && $order->tracking_number !== $shipment->tracking_number) {
                $order->update(['tracking_number' => $shipment->tracking_number]);
            }
        });
    }

    protected $fillable = [
        'order_id',
        'driver_id',
        'tracking_number',
        'carrier',
        'status',
        'shipped_at',
        'driver_commission_distance_km',
        'driver_commission_distance_source',
        'driver_commission_rate_per_km',
        'driver_commission_basis_amount',
        'driver_commission_rate_percent',
        'driver_commission_amount',
        'driver_commission_earned_at',
        'driver_commission_paid_at',
        'driver_commission_paid_by',
        'driver_commission_payment_reference',
    ];

    protected $casts = [
        'shipped_at' => 'datetime',
        'driver_commission_distance_km' => 'decimal:3',
        'driver_commission_rate_per_km' => 'decimal:2',
        'driver_commission_basis_amount' => 'decimal:2',
        'driver_commission_rate_percent' => 'decimal:2',
        'driver_commission_amount' => 'decimal:2',
        'driver_commission_earned_at' => 'datetime',
        'driver_commission_paid_at' => 'datetime',
    ];

    /**
     * Relationship: A shipment belongs to an order.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function commissionPaidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_commission_paid_by');
    }

    /**
     * Relationship: A shipment has many tracking history records.
     */
    public function trackingHistory(): HasMany
    {
        return $this->hasMany(TrackingHistory::class)->orderBy('timestamp', 'desc');
    }
}


<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DriverApplication extends Model
{
    protected $fillable = [
        'user_id',
        'license_serial_number',
        'vehicle_type',
        'license_photo_path',
        'or_photo_path',
        'cr_photo_path',
        'status',
        'rejection_reason',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function getVehicleTypeLabelAttribute(): ?string
    {
        return match ($this->vehicle_type) {
            'two_wheeled' => 'Two-wheeled',
            'four_wheeled' => 'Four-wheeled',
            default => null,
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'label',
        'recipient_name',
        'phone_number',
        'street_address',
        'barangay',
        'city',
        'province',
        'postal_code',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getFullNameAttribute(): ?string
    {
        return $this->recipient_name;
    }

    public function getPhoneAttribute(): ?string
    {
        return $this->phone_number;
    }

    public function getFullAddressAttribute()
    {
        return collect([
            $this->street_address,
            $this->barangay,
            $this->city,
            $this->province,
            $this->postal_code,
        ])->filter()->implode(', ');
    }

    public function getAddressTypeLabelAttribute()
    {
        return ucfirst($this->address_type);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    public function scopeHome($query)
    {
        return $query->where('address_type', 'home');
    }

    public function scopeWork($query)
    {
        return $query->where('address_type', 'work');
    }
}
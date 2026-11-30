<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminCommissionWithdrawal extends Model
{
    protected $fillable = [
        'admin_id',
        'payment_method_id',
        'amount',
        'status',
        'bank_name',
        'account_name',
        'account_number',
        'reference',
        'admin_note',
        'processed_at',
    ];

    protected $hidden = [
        'account_number',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'account_number' => 'encrypted',
        'processed_at' => 'datetime',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id')->withTrashed();
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}

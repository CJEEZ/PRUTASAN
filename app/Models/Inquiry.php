<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    use HasFactory;

    public const CATEGORY_ARINDO_AUTO_REPLY = 'arindo_auto_reply';

    protected $fillable = [
        'conversation_id',
        'product_id',
        'name',
        'email',
        'subject',
        'message',
        'is_read',
        'status',
        'user_id',
        'sender_id',
        'recipient_id',
        'recipient_email',
        'thread_key',
        'category',
        'target_role',
        'priority',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'booking_id',
        'payment_method',
        'payment_channel',
        'amount',
        'status',
        'payment_url',
        'payment_session_id',
        'payment_request_id',
        'bridge_token_hash',
        'bridge_expires_at',
        'bridge_paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'bridge_expires_at' => 'datetime',
            'bridge_paid_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}

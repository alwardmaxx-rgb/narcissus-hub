<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['booking_id', 'wallet_id', 'transaction_ref', 'payer_phone', 'amount', 'status', 'method', 'reviewed_by', 'reviewed_at', 'reject_reason', 'gateway_response'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime', 'gateway_response' => 'array', 'amount' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

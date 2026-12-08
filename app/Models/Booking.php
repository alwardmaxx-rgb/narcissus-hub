<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'code', 'source', 'created_by', 'facility_id', 'guest_name', 'guest_phone', 'start_date', 'end_date', 'quantity', 'guests',
        'total', 'discount', 'coupon_id', 'amount_due_now', 'amount_paid', 'status', 'hold_expires_at', 'confirmed_at',
        'ezee_reservation_no', 'checked_out_at', 'arrival_reminder_sent_at', 'checkout_reminder_sent_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => BookingStatus::class,
            'hold_expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'arrival_reminder_sent_at' => 'datetime',
            'checkout_reminder_sent_at' => 'datetime',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function smsMessages(): HasMany
    {
        return $this->hasMany(SmsMessage::class)->latest();
    }

    public const SOURCES = ['website' => 'الموقع', 'phone' => 'هاتف', 'walkin' => 'حضور مباشر'];

    public function rooms(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Room::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(StaffTask::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function remaining(): int
    {
        return max(0, $this->total - $this->amount_paid);
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }
}

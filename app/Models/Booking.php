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
        'ezee_reservation_no', 'checked_out_at', 'checked_in_at', 'precheckin_at', 'id_type', 'id_number', 'id_file', 'arrival_time', 'thankyou_sent_at', 'arrival_reminder_sent_at', 'checkout_reminder_sent_at', 'notes',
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
            'checked_in_at' => 'datetime',
            'precheckin_at' => 'datetime',
            'thankyou_sent_at' => 'datetime',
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

    public function charges(): HasMany
    {
        return $this->hasMany(BookingCharge::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class)->latest('id');
    }

    public function review(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Review::class);
    }

    /** Room price plus extras (room service, late checkout...) */
    public function billTotal(): int
    {
        return $this->total + (int) $this->charges()->sum('amount');
    }

    public function remaining(): int
    {
        return max(0, $this->billTotal() - $this->amount_paid);
    }

    public function nights(): int
    {
        return max(1, (int) $this->start_date->diffInDays($this->end_date));
    }

    /** Short secret in the guest's links, so nobody can open another guest's page by guessing the code. */
    public function guestToken(): string
    {
        return substr(hash_hmac('sha256', 'guest|'.$this->code, (string) config('app.key')), 0, 10);
    }

    /** Link to the guest's own page: stay (services, extend, points), precheckin or review. */
    public function guestUrl(string $page = 'stay'): string
    {
        return route('guest.'.$page, ['booking' => $this->code, 'token' => $this->guestToken()]);
    }

    /** In the hotel now (or arriving today) and not yet checked out. */
    public function isStaying(): bool
    {
        return $this->status === \App\Enums\BookingStatus::Confirmed && ! $this->checked_out_at
            && $this->start_date->lte(today()) && $this->end_date->gte(today());
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }
}

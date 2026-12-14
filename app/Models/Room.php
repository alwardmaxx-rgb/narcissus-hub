<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Room extends Model
{
    public const STATUSES = [
        'ready' => 'جاهزة',
        'dirty' => 'تحتاج تنظيف',
        'cleaning' => 'قيد التنظيف',
        'maintenance' => 'صيانة',
    ];

    protected $fillable = ['facility_id', 'number', 'floor', 'status', 'notes', 'active', 'token'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function bookings(): BelongsToMany
    {
        return $this->belongsToMany(Booking::class);
    }

    /** The booking staying in this room right now. */
    public function currentBooking(): ?Booking
    {
        // Checked in at reception, or confirmed for today even if the desk did not press "check-in".
        return $this->bookings()->where('status', 'confirmed')->whereNull('checked_out_at')
            ->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())
            ->orderByRaw('checked_in_at is null')->latest('start_date')->first();
    }

    public function qrUrl(): string
    {
        if (! $this->token) {
            $this->update(['token' => \Illuminate\Support\Str::random(16)]);
        }

        return route('guest.room', $this->token);
    }

    public function label(): string
    {
        return $this->facility->name.' '.$this->number;
    }
}

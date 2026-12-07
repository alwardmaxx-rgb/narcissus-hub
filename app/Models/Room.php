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

    protected $fillable = ['facility_id', 'number', 'floor', 'status', 'notes', 'active'];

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

    public function label(): string
    {
        return $this->facility->name.' '.$this->number;
    }
}

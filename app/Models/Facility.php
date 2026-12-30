<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    public const KINDS = [
        'room' => 'غرف',
        'chalet' => 'شاليهات',
        'hall' => 'القاعة',
        'pool' => 'المسبح',
        'package' => 'الباقات',
        'restaurant' => 'المطعم',
    ];

    protected $fillable = ['kind', 'name', 'description', 'units', 'price', 'price_unit', 'deposit_percent', 'max_guests', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'units' => 'integer', 'price' => 'integer', 'deposit_percent' => 'integer', 'max_guests' => 'integer'];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('number');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Nightly stays end the morning after; day/person bookings are a single day. */
    public function isNightly(): bool
    {
        return $this->price_unit === 'night';
    }
}

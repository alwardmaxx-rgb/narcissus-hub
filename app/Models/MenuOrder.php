<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuOrder extends Model
{
    public const STATUSES = [
        'new' => 'جديد',
        'preparing' => 'قيد التحضير',
        'on_the_way' => 'في الطريق إليك',
        'delivered' => 'تم التسليم',
        'cancelled' => 'ملغي',
    ];

    /** Which status a staff member can move an order to from each status. */
    public const NEXT = [
        'new' => ['preparing', 'cancelled'],
        'preparing' => ['on_the_way', 'delivered', 'cancelled'],
        'on_the_way' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public const LOCATIONS = [
        'room' => 'غرفة',
        'table' => 'طاولة',
        'pickup' => 'استلام من المطعم',
    ];

    protected $fillable = [
        'code', 'guest_name', 'guest_phone', 'location_type', 'location', 'notes', 'total', 'status',
        'handled_by', 'accepted_at', 'delivered_at', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return ['total' => 'integer', 'accepted_at' => 'datetime', 'delivered_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuOrderItem::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function whereLabel(): string
    {
        $type = self::LOCATIONS[$this->location_type] ?? $this->location_type;

        return $this->location ? "{$type} {$this->location}" : $type;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['new', 'preparing', 'on_the_way'], true);
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }
}

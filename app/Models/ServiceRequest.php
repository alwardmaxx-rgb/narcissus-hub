<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceRequest extends Model
{
    public const TYPES = [
        'food' => 'طلب طعام', 'housekeeping' => 'مناشف وتنظيف', 'maintenance' => 'صيانة',
        'extend' => 'تمديد الإقامة', 'late_checkout' => 'تأخير المغادرة',
    ];

    public const STATUSES = ['new' => 'تم الاستلام', 'in_progress' => 'قيد التنفيذ', 'delivered' => 'تم التوصيل', 'rejected' => 'تعذّر التنفيذ'];

    protected $fillable = ['room_id', 'booking_id', 'type', 'items', 'total', 'notes', 'status', 'staff_note', 'handled_by', 'delivered_at'];

    protected function casts(): array
    {
        return ['items' => 'array', 'delivered_at' => 'datetime', 'total' => 'integer'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function statusLabel(): string
    {
        return in_array($this->type, ['extend', 'late_checkout'], true)
            ? ['new' => 'بانتظار موافقة الاستقبال', 'in_progress' => 'قيد المراجعة', 'delivered' => 'تمت الموافقة', 'rejected' => 'غير متاح'][$this->status]
            : self::STATUSES[$this->status];
    }

    public function summary(): string
    {
        $items = collect($this->items ?? [])->map(fn ($i) => ($i['qty'] ?? 1).'× '.$i['name'])->implode('، ');

        return self::TYPES[$this->type].($items ? ": {$items}" : '').($this->notes ? " ({$this->notes})" : '');
    }
}

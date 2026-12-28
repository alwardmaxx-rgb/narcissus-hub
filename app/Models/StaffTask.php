<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffTask extends Model
{
    public const TYPES = ['prepare' => 'تجهيز لضيف قادم', 'clean' => 'تنظيف بعد الخروج', 'other' => 'مهمة'];

    public const STATUSES = ['open' => 'جديدة', 'in_progress' => 'قيد التنفيذ', 'done' => 'منجزة', 'cancelled' => 'ملغاة'];

    protected $fillable = ['type', 'room_id', 'booking_id', 'facility_id', 'title', 'notes', 'due_date', 'status', 'assigned_to', 'created_by', 'done_by', 'started_at', 'done_at'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'started_at' => 'datetime', 'done_at' => 'datetime'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function doneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['open', 'in_progress']);
    }

    /** Workers see their own tasks and the unassigned ones; everyone else sees all. */
    public function scopeVisibleTo($query, User $user)
    {
        return $query->when($user->role === 'housekeeping', fn ($q) => $q->where(fn ($w) => $w->whereNull('assigned_to')->orWhere('assigned_to', $user->id)));
    }
}

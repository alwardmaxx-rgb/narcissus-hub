<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuItem extends Model
{
    protected $fillable = ['menu_category_id', 'name', 'name_en', 'price', 'kcal', 'image', 'sort', 'available'];

    protected function casts(): array
    {
        return ['available' => 'boolean', 'price' => 'integer', 'kcal' => 'integer', 'sort' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    /** Guests can only order items that are switched on and have a price. */
    public function orderable(): bool
    {
        return $this->available && $this->price !== null && $this->category?->active !== false;
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset('images/menu/'.$this->image) : null;
    }
}

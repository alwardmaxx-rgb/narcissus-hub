<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceItem extends Model
{
    public const CATEGORIES = ['food' => 'طعام وشراب', 'housekeeping' => 'مناشف وتنظيف', 'maintenance' => 'صيانة'];

    protected $fillable = ['category', 'name', 'price', 'active', 'sort'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'price' => 'integer'];
    }
}

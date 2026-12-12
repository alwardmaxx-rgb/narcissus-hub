<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuOrderItem extends Model
{
    protected $fillable = ['menu_order_id', 'menu_item_id', 'name', 'price', 'quantity', 'line_total'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'quantity' => 'integer', 'line_total' => 'integer'];
    }
}

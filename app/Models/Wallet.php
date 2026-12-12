<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    protected $fillable = ['code', 'name', 'merchant_number', 'merchant_name', 'adapter', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}

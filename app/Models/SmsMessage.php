<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsMessage extends Model
{
    protected $fillable = ['booking_id', 'to', 'event', 'body', 'status', 'provider_response'];
}

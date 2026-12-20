<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A staff phone's key for the notifications feed (the app checks it every 30 seconds). */
class AppToken extends Model
{
    protected $fillable = ['user_id', 'token_hash', 'device', 'last_used_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Creates a token and returns the plain value, which is shown once and never stored. */
    public static function issue(User $user, ?string $device): string
    {
        $plain = Str::random(48);
        self::create(['user_id' => $user->id, 'token_hash' => hash('sha256', $plain), 'device' => $device ? Str::limit($device, 95, '') : null]);

        return $plain;
    }

    public static function findPlain(?string $plain): ?self
    {
        return $plain ? self::with('user')->where('token_hash', hash('sha256', $plain))->first() : null;
    }
}

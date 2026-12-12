<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $ability)
    {
        abort_unless($request->user()?->hasPermission($ability), 403, 'ليست لديك صلاحية لهذه الصفحة.');

        return $next($request);
    }
}

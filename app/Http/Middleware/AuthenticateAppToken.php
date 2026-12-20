<?php

namespace App\Http\Middleware;

use App\Models\AppToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Bearer token of the staff app, for the JSON feed only (pages use the normal sign-in). */
class AuthenticateAppToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = AppToken::findPlain($request->bearerToken());
        if (! $token || ! $token->user || ! \App\Support\StaffApp::sections($token->user)) {
            return response()->json(['message' => 'unauthenticated'], 401);
        }
        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinutes(5))) {
            $token->forceFill(['last_used_at' => now()])->save();
        }
        Auth::setUser($token->user);
        $request->attributes->set('app_token', $token);

        return $next($request);
    }
}

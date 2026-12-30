<?php

namespace App\Http\Middleware;

use App\Poker\Player;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class IdentifyPlayer
{
    public function handle(Request $request, Closure $next)
    {
        if (! Player::fromRequest($request)) {
            $token = Str::random(40);
            $request->attributes->set(Player::COOKIE, $token);
            Cookie::queue(Cookie::make(Player::COOKIE, $token, 60 * 24 * 365, httpOnly: true, sameSite: 'lax'));
        }

        return $next($request);
    }
}

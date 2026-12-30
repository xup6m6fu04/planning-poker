<?php

namespace App\Providers;

use App\Poker\Player;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 頻道授權時的使用者 id 是該房間的 memberId，不會洩漏 cookie 內的 token
        Auth::viaRequest('poker', function (Request $request) {
            $player = Player::fromRequest($request);
            $channel = (string) $request->input('channel_name');
            if (! $player || ! str_starts_with($channel, 'presence-room.')) {
                return null;
            }

            return new GenericUser(['id' => $player->memberId(substr($channel, strlen('presence-room.')))]);
        });
    }
}

<?php

namespace App\Poker;

use Illuminate\Http\Request;

/**
 * 以長效加密 cookie 辨識瀏覽器，不需要註冊帳號。
 * cookie 內的 token 是秘密，對外一律只使用各房間各自衍生的 memberId。
 */
class Player
{
    public const COOKIE = 'poker_player';

    public function __construct(private readonly string $token) {}

    public static function fromRequest(Request $request): ?self
    {
        $token = $request->attributes->get(self::COOKIE) ?? $request->cookie(self::COOKIE);

        return is_string($token) && $token !== '' ? new self($token) : null;
    }

    public function memberId(string $roomCode): string
    {
        return substr(hash('sha256', $roomCode.'|'.$this->token), 0, 16);
    }
}

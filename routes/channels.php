<?php

use App\Poker\RoomRepository;
use Illuminate\Support\Facades\Broadcast;

// 只有房內成員能訂閱；在線狀態由 presence channel 提供
Broadcast::channel('room.{code}', function ($user, string $code) {
    $room = app(RoomRepository::class)->find($code);

    return $room?->hasMember($user->id) ? ['id' => $user->id] : false;
}, ['guards' => ['poker']]);

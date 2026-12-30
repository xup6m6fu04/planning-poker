<?php

namespace App\Events;

use App\Poker\Room;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class RoomUpdated implements ShouldBroadcastNow
{
    private array $state;

    public function __construct(Room $room)
    {
        $this->state = $room->publicState();
    }

    public function broadcastOn(): PresenceChannel
    {
        return new PresenceChannel('room.'.$this->state['code']);
    }

    public function broadcastAs(): string
    {
        return 'room.updated';
    }

    public function broadcastWith(): array
    {
        // Pusher 協定會把內容再編碼一次，所以量兩次編碼後的長度
        $bytes = strlen(json_encode(json_encode($this->state)));

        return $bytes <= config('poker.max_broadcast_bytes')
            ? ['version' => $this->state['version'], 'state' => $this->state]
            : ['version' => $this->state['version'], 'state' => null];
    }
}

<?php

namespace App\Poker;

use App\Events\RoomUpdated;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Throwable;

class RoomRepository
{
    // 去掉 0/O、1/I/L 等容易看錯的字
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public function find(string $code): ?Room
    {
        $data = $this->store()->get($this->key($code));

        return is_array($data) ? Room::fromArray($data) : null;
    }

    /** @param Closure(string): Room $factory */
    public function create(Closure $factory): Room
    {
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $room = $factory($code);
        } while (! $this->store()->add($this->key($code), $room->toArray(), config('poker.ttl')));

        return $room;
    }

    /**
     * 在鎖內修改房間，成功後廣播。$mutate 回傳 false 代表不需要儲存。
     *
     * @param  Closure(Room): mixed  $mutate
     */
    public function update(string $code, Closure $mutate): Room
    {
        [$room, $changed] = $this->store()->lock("poker:lock:{$code}", 5)->block(3, function () use ($code, $mutate) {
            $room = $this->find($code) ?? abort(404, '房間不存在或已過期');

            if ($mutate($room) === false) {
                return [$room, false];
            }
            $room->touch();
            $this->store()->put($this->key($code), $room->toArray(), config('poker.ttl'));

            return [$room, true];
        });

        if ($changed) {
            try {
                broadcast(new RoomUpdated($room));
            } catch (Throwable $e) {
                // WebSocket 掛掉時操作仍然有效，前端會改用輪詢取得狀態
                report($e);
            }
        }

        return $room;
    }

    private function store(): Repository
    {
        return Cache::store(config('poker.store'));
    }

    private function key(string $code): string
    {
        return "poker:room:{$code}";
    }
}

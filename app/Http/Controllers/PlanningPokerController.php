<?php

namespace App\Http\Controllers;

use App\Poker\Player;
use App\Poker\Room;
use App\Poker\RoomRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** 頁面與進出房間 */
class PlanningPokerController extends Controller
{
    public function __construct(private readonly RoomRepository $rooms) {}

    public function index()
    {
        return Inertia::render('PlanningPoker/Index', [
            'decks' => config('poker.decks'),
        ]);
    }

    public function store(Request $request)
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:20'],
            'deck' => ['nullable', Rule::in(array_keys(config('poker.decks')))],
        ]);
        $cards = config('poker.decks')[$input['deck'] ?? config('poker.default_deck')];
        $player = Player::fromRequest($request);

        $room = $this->rooms->create(
            fn (string $code) => Room::create($code, $player->memberId($code), $input['name'], $cards),
        );

        return to_route('poker.room', $room->code());
    }

    /** 首頁輸入房間代碼 */
    public function find(Request $request)
    {
        $code = $this->validCode($request);

        return to_route('poker.room', $code);
    }

    public function show(Request $request, string $code)
    {
        $code = Str::upper($code);
        $room = $this->rooms->find($code);
        if (! $room) {
            return to_route('poker.index')->withErrors(['room_code' => '房間不存在或已過期']);
        }

        $memberId = Player::fromRequest($request)->memberId($code);
        if (! $room->hasMember($memberId)) {
            return Inertia::render('PlanningPoker/JoinRoom', ['roomCode' => $code]);
        }

        return Inertia::render('PlanningPoker/Room', [
            'state' => $room->publicState(),
            'me' => $room->privateState($memberId),
            'decks' => config('poker.decks'),
        ]);
    }

    public function join(Request $request, string $code)
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:20'],
            'spectator' => ['boolean'],
        ]);
        $memberId = Player::fromRequest($request)->memberId($code);

        $this->rooms->update($code, function (Room $room) use ($memberId, $input) {
            if (! $room->hasMember($memberId) && $room->isFull()) {
                throw ValidationException::withMessages(['name' => '房間人數已滿']);
            }
            $room->join($memberId, $input['name'], $input['spectator'] ?? false);
        });

        return to_route('poker.room', $code);
    }

    /** 用主持人金鑰在其他裝置接手主持 */
    public function claimHost(Request $request)
    {
        $code = $this->validCode($request, 'host_room_code');
        $key = $request->validate(['host_key' => ['required', 'string', 'max:20']])['host_key'];
        $memberId = Player::fromRequest($request)->memberId($code);

        $this->rooms->update($code, function (Room $room) use ($memberId, $key) {
            if (! $room->claimHost($memberId, $key)) {
                throw ValidationException::withMessages(['host_key' => '主持人金鑰不正確']);
            }
        });

        return to_route('poker.room', $code);
    }

    private function validCode(Request $request, string $field = 'room_code'): string
    {
        $request->validate([$field => ['required', 'string', 'max:12']]);
        $code = Str::upper(trim($request->string($field)));
        if (! $this->rooms->find($code)) {
            throw ValidationException::withMessages([$field => '房間不存在或已過期']);
        }

        return $code;
    }
}

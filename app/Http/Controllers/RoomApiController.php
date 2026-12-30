<?php

namespace App\Http\Controllers;

use App\Poker\Player;
use App\Poker\Room;
use App\Poker\RoomRepository;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** 房間內的操作。每個動作都回傳最新狀態，不必等廣播。 */
class RoomApiController extends Controller
{
    public function __construct(private readonly RoomRepository $rooms) {}

    public function show(Request $request, string $code): JsonResponse
    {
        $room = $this->rooms->find($code) ?? abort(404, '房間不存在或已過期');
        $memberId = $this->memberId($request, $code);
        abort_unless($room->hasMember($memberId), 403, '你已不在這個房間');

        return $this->respond($room, $memberId);
    }

    public function vote(Request $request, string $code): JsonResponse
    {
        $card = $request->validate(['card' => ['present', 'nullable', 'string', 'max:10']])['card'];

        return $this->asMember($request, $code, fn (Room $room, string $id) => $room->vote($id, $card)
            ?: abort(409, '現在不能投這張牌'));
    }

    public function updateMe(Request $request, string $code): JsonResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:20'],
            'spectator' => ['required', 'boolean'],
        ]);

        return $this->asMember($request, $code, fn (Room $room, string $id) => $room->join($id, $input['name'], $input['spectator']));
    }

    public function leave(Request $request, string $code): JsonResponse
    {
        $memberId = $this->memberId($request, $code);
        $this->rooms->update($code, fn (Room $room) => $room->hasMember($memberId) ? $room->remove($memberId) : false);

        return response()->json(['ok' => true]);
    }

    public function reveal(Request $request, string $code): JsonResponse
    {
        return $this->asHost($request, $code, fn (Room $room) => $room->reveal() ?: abort(409, '還沒有人投票'));
    }

    public function restart(Request $request, string $code): JsonResponse
    {
        return $this->asHost($request, $code, fn (Room $room) => $room->restartVoting());
    }

    public function next(Request $request, string $code): JsonResponse
    {
        $estimate = $request->validate(['estimate' => ['nullable', 'string', 'max:10']])['estimate'] ?? null;

        return $this->asHost($request, $code, fn (Room $room) => $room->next($estimate));
    }

    public function configure(Request $request, string $code): JsonResponse
    {
        $input = $request->validate([
            'cards' => ['sometimes', 'array', 'min:2', 'max:20'],
            'cards.*' => ['required', 'string', 'max:6', 'distinct:strict'],
            'auto_reveal' => ['sometimes', 'boolean'],
        ]);

        return $this->asHost($request, $code, fn (Room $room) => $room->configure(
            isset($input['cards']) ? array_values($input['cards']) : null,
            $input['auto_reveal'] ?? null,
        ));
    }

    public function timer(Request $request, string $code): JsonResponse
    {
        $seconds = $request->validate(['seconds' => ['required', 'integer', 'between:0,3600']])['seconds'];

        return $this->asHost($request, $code, fn (Room $room) => $room->startTimer((int) $seconds));
    }

    public function removeMember(Request $request, string $code, string $member): JsonResponse
    {
        return $this->asHost($request, $code, function (Room $room) use ($member) {
            abort_if($room->isHost($member), 422, '不能移除主持人');

            return $room->hasMember($member) ? $room->remove($member) : false;
        });
    }

    public function addItems(Request $request, string $code): JsonResponse
    {
        $text = $request->validate(['titles' => ['required', 'string', 'max:30000']])['titles'];
        $titles = collect(preg_split('/\R/u', $text))
            ->map(fn ($line) => mb_substr(trim($line), 0, 120))
            ->filter(fn ($line) => $line !== '')
            ->values()->all();

        return $this->asHost($request, $code, fn (Room $room) => $room->addItems($titles));
    }

    public function selectItem(Request $request, string $code, string $item): JsonResponse
    {
        return $this->asHost($request, $code, fn (Room $room) => $room->selectItem($item) ?: abort(404, '找不到項目'));
    }

    public function removeItem(Request $request, string $code, string $item): JsonResponse
    {
        return $this->asHost($request, $code, fn (Room $room) => $room->removeItem($item));
    }

    public function export(Request $request, string $code)
    {
        $room = $this->rooms->find($code) ?? abort(404);
        abort_unless($room->hasMember($this->memberId($request, $code)), 403);

        return response()->streamDownload(function () use ($room) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // 讓 Excel 正確辨識 UTF-8
            fputcsv($out, ['項目', '估點'], escape: '');
            foreach ($room->items() as $item) {
                fputcsv($out, [self::csvSafe($item['title']), self::csvSafe($item['estimate'] ?? '')], escape: '');
            }
            fclose($out);
        }, "planning-poker-{$code}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** 避免試算表把內容當成公式執行 */
    private static function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function asMember(Request $request, string $code, Closure $action): JsonResponse
    {
        $memberId = $this->memberId($request, $code);
        $room = $this->rooms->update($code, function (Room $room) use ($memberId, $action) {
            abort_unless($room->hasMember($memberId), 403, '你已不在這個房間');

            return $action($room, $memberId);
        });

        return $this->respond($room, $memberId);
    }

    private function asHost(Request $request, string $code, Closure $action): JsonResponse
    {
        return $this->asMember($request, $code, function (Room $room, string $memberId) use ($action) {
            abort_unless($room->isHost($memberId), 403, '只有主持人可以操作');

            return $action($room);
        });
    }

    private function memberId(Request $request, string $code): string
    {
        return Player::fromRequest($request)->memberId($code);
    }

    private function respond(Room $room, string $memberId): JsonResponse
    {
        return response()->json([
            'state' => $room->publicState(),
            'me' => $room->privateState($memberId),
        ]);
    }
}

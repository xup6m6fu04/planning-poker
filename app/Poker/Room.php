<?php

namespace App\Poker;

use Illuminate\Support\Str;

/**
 * 單一房間的狀態與規則。整個房間是一份陣列，由 RoomRepository 在鎖內讀寫。
 */
class Room
{
    public const VOTING = 'voting';

    public const REVEALED = 'revealed';

    private function __construct(private array $data) {}

    public static function create(string $code, string $hostId, string $hostName, array $cards): self
    {
        $room = new self([
            'code' => $code,
            'host_id' => $hostId,
            'host_key' => Str::upper(Str::random(10)),
            'version' => 0,
            'status' => self::VOTING,
            'cards' => $cards,
            'auto_reveal' => false,
            'timer_ends_at' => null,
            'members' => [],
            'votes' => [],
            'items' => [],
            'current_item' => null,
        ]);
        $room->join($hostId, $hostName, false);

        return $room;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function toArray(): array
    {
        return $this->data;
    }

    public function code(): string
    {
        return $this->data['code'];
    }

    public function version(): int
    {
        return $this->data['version'];
    }

    public function touch(): void
    {
        $this->data['version']++;
    }

    public function hostKey(): string
    {
        return $this->data['host_key'];
    }

    public function isHost(string $memberId): bool
    {
        return $this->data['host_id'] === $memberId;
    }

    public function hasMember(string $memberId): bool
    {
        return isset($this->data['members'][$memberId]);
    }

    public function memberName(string $memberId): string
    {
        return $this->data['members'][$memberId]['name'];
    }

    public function isFull(): bool
    {
        return count($this->data['members']) >= config('poker.max_members');
    }

    public function voteOf(string $memberId): ?string
    {
        return $this->data['votes'][$memberId] ?? null;
    }

    public function items(): array
    {
        return $this->data['items'];
    }

    public function join(string $memberId, string $name, bool $spectator): void
    {
        $this->data['members'][$memberId] = [
            'name' => $this->uniqueName($name, $memberId),
            'spectator' => $spectator,
        ];
        if ($spectator) {
            unset($this->data['votes'][$memberId]);
        }
        $this->autoReveal();
    }

    public function remove(string $memberId): void
    {
        unset($this->data['members'][$memberId], $this->data['votes'][$memberId]);
        $this->autoReveal();
    }

    public function claimHost(string $memberId, string $key): bool
    {
        if (! hash_equals($this->data['host_key'], Str::upper(trim($key)))) {
            return false;
        }

        $previous = $this->data['host_id'];
        if ($previous !== $memberId && $this->hasMember($previous) && ! $this->hasMember($memberId)) {
            // 換裝置接手：沿用原主持人的名稱與投票，不留下重複的人
            $this->data['members'][$memberId] = $this->data['members'][$previous];
            if (isset($this->data['votes'][$previous])) {
                $this->data['votes'][$memberId] = $this->data['votes'][$previous];
            }
            unset($this->data['members'][$previous], $this->data['votes'][$previous]);
        } elseif (! $this->hasMember($memberId)) {
            $this->join($memberId, 'Host', false);
        }
        $this->data['host_id'] = $memberId;

        return true;
    }

    /** 回傳 false 代表目前不能投這張牌 */
    public function vote(string $memberId, ?string $card): bool
    {
        if ($this->data['status'] !== self::VOTING || $this->data['members'][$memberId]['spectator']) {
            return false;
        }
        if ($card === null) {
            unset($this->data['votes'][$memberId]);

            return true;
        }
        if (! in_array($card, $this->data['cards'], true)) {
            return false;
        }
        $this->data['votes'][$memberId] = $card;
        $this->autoReveal();

        return true;
    }

    public function reveal(): bool
    {
        if (! $this->data['votes']) {
            return false;
        }
        $this->data['status'] = self::REVEALED;
        $this->data['timer_ends_at'] = null;

        return true;
    }

    public function restartVoting(): void
    {
        $this->data['status'] = self::VOTING;
        $this->data['votes'] = [];
        $this->data['timer_ends_at'] = null;
    }

    /** 記錄目前項目的估點，並前往下一個還沒估的項目 */
    public function next(?string $estimate): void
    {
        $index = $this->currentIndex();
        if ($index !== null && $estimate !== null) {
            $this->data['items'][$index]['estimate'] = $estimate;
        }

        $count = count($this->data['items']);
        for ($step = 1; $step <= $count; $step++) {
            $item = $this->data['items'][(($index ?? -1) + $step) % $count];
            if ($item['estimate'] === null) {
                $this->data['current_item'] = $item['id'];
                break;
            }
        }
        $this->restartVoting();
    }

    public function configure(?array $cards, ?bool $autoReveal): void
    {
        if ($cards !== null && $cards !== $this->data['cards']) {
            $this->data['cards'] = $cards;
            $this->restartVoting();
        }
        if ($autoReveal !== null) {
            $this->data['auto_reveal'] = $autoReveal;
            $this->autoReveal();
        }
    }

    public function startTimer(int $seconds): void
    {
        $this->data['timer_ends_at'] = $seconds > 0 ? now()->getTimestampMs() + $seconds * 1000 : null;
    }

    /** @param list<string> $titles */
    public function addItems(array $titles): void
    {
        $space = config('poker.max_items') - count($this->data['items']);
        foreach (array_slice($titles, 0, max(0, $space)) as $title) {
            $this->data['items'][] = ['id' => Str::lower(Str::random(8)), 'title' => $title, 'estimate' => null];
        }
        $this->data['current_item'] ??= $this->data['items'][0]['id'] ?? null;
    }

    public function selectItem(string $itemId): bool
    {
        if ($this->indexOf($itemId) === null) {
            return false;
        }
        if ($this->data['current_item'] !== $itemId) {
            $this->data['current_item'] = $itemId;
            $this->restartVoting();
        }

        return true;
    }

    public function removeItem(string $itemId): bool
    {
        $index = $this->indexOf($itemId);
        if ($index === null) {
            return false;
        }
        array_splice($this->data['items'], $index, 1);
        if ($this->data['current_item'] === $itemId) {
            $this->data['current_item'] = $this->data['items'][$index]['id'] ?? $this->data['items'][0]['id'] ?? null;
            $this->restartVoting();
        }

        return true;
    }

    /** 可以送給房內所有人的狀態。開牌前只有「誰投了」，沒有票值。 */
    public function publicState(): array
    {
        $revealed = $this->data['status'] === self::REVEALED;

        $members = [];
        foreach ($this->data['members'] as $id => $member) {
            $members[] = [
                'id' => (string) $id,
                'name' => $member['name'],
                'spectator' => $member['spectator'],
                'host' => $this->isHost((string) $id),
                'voted' => isset($this->data['votes'][$id]),
                'vote' => $revealed ? ($this->data['votes'][$id] ?? null) : null,
            ];
        }

        return [
            'code' => $this->data['code'],
            'version' => $this->data['version'],
            'status' => $this->data['status'],
            'cards' => $this->data['cards'],
            'auto_reveal' => $this->data['auto_reveal'],
            'timer_ends_at' => $this->data['timer_ends_at'],
            'now' => now()->getTimestampMs(),
            'members' => $members,
            'items' => $this->data['items'],
            'current_item' => $this->data['current_item'],
            'stats' => $revealed ? VoteStats::calculate($this->data['votes'], $this->data['cards']) : null,
        ];
    }

    /** 只能回給本人的資料 */
    public function privateState(string $memberId): array
    {
        return [
            'id' => $memberId,
            'vote' => $this->voteOf($memberId),
            'is_host' => $this->isHost($memberId),
            'host_key' => $this->isHost($memberId) ? $this->hostKey() : null,
        ];
    }

    private function autoReveal(): void
    {
        if (! $this->data['auto_reveal'] || $this->data['status'] !== self::VOTING) {
            return;
        }
        $voters = array_filter($this->data['members'], fn ($m) => ! $m['spectator']);
        if ($voters && ! array_diff_key($voters, $this->data['votes'])) {
            $this->reveal();
        }
    }

    private function uniqueName(string $name, string $memberId): string
    {
        $taken = [];
        foreach ($this->data['members'] as $id => $member) {
            if ((string) $id !== $memberId) {
                $taken[] = $member['name'];
            }
        }
        $candidate = $name;
        for ($n = 2; in_array($candidate, $taken, true); $n++) {
            $candidate = "{$name} ({$n})";
        }

        return $candidate;
    }

    private function currentIndex(): ?int
    {
        return $this->data['current_item'] === null ? null : $this->indexOf($this->data['current_item']);
    }

    private function indexOf(string $itemId): ?int
    {
        $index = array_search($itemId, array_column($this->data['items'], 'id'), true);

        return $index === false ? null : $index;
    }
}

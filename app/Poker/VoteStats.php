<?php

namespace App\Poker;

class VoteStats
{
    private const SKIP = ['?', '☕'];

    /**
     * @param  array<string, string>  $votes  memberId => card
     * @param  list<string>  $deck
     */
    public static function calculate(array $votes, array $deck): array
    {
        $counts = array_count_values(array_map('strval', array_values($votes)));

        $distribution = [];
        foreach ($deck as $card) {
            if (isset($counts[$card])) {
                $distribution[] = ['card' => $card, 'count' => $counts[$card]];
            }
        }

        // 最多票的估點；同票時取較大的，避免低估
        $mode = null;
        $modeCount = 0;
        $counted = 0;
        foreach ($distribution as $row) {
            if (in_array($row['card'], self::SKIP, true)) {
                continue;
            }
            $counted += $row['count'];
            if ($row['count'] >= $modeCount) {
                [$mode, $modeCount] = [$row['card'], $row['count']];
            }
        }

        $numbers = array_values(array_filter(
            array_map(self::toNumber(...), array_values($votes)),
            fn ($n) => $n !== null,
        ));

        return [
            'distribution' => $distribution,
            'mode' => $mode,
            'consensus' => $counted ? (int) round($modeCount / $counted * 100) : null,
            'average' => $numbers ? round(array_sum($numbers) / count($numbers), 1) : null,
        ];
    }

    private static function toNumber(string $card): ?float
    {
        if ($card === '½') {
            return 0.5;
        }

        return is_numeric($card) ? (float) $card : null;
    }
}

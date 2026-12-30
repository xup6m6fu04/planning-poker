<?php

namespace Tests\Unit;

use App\Poker\VoteStats;
use PHPUnit\Framework\TestCase;

class VoteStatsTest extends TestCase
{
    public function test_numeric_votes(): void
    {
        $stats = VoteStats::calculate(['a' => '5', 'b' => '5', 'c' => '½', 'd' => '?'], ['½', '5', '?', '☕']);

        $this->assertSame('5', $stats['mode']);
        $this->assertSame(67, $stats['consensus']);
        $this->assertSame(3.5, $stats['average']);
        $this->assertSame([['card' => '½', 'count' => 1], ['card' => '5', 'count' => 2], ['card' => '?', 'count' => 1]], $stats['distribution']);
    }

    public function test_ties_pick_the_larger_card(): void
    {
        $this->assertSame('8', VoteStats::calculate(['a' => '5', 'b' => '8'], ['5', '8'])['mode']);
    }

    public function test_non_numeric_decks_have_no_average(): void
    {
        $stats = VoteStats::calculate(['a' => 'M', 'b' => 'M'], ['S', 'M']);
        $this->assertNull($stats['average']);
        $this->assertSame(100, $stats['consensus']);

        $this->assertNull(VoteStats::calculate(['a' => '☕'], ['5', '☕'])['mode']);
    }
}

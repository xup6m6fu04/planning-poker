<?php

namespace Tests\Feature;

use App\Events\RoomUpdated;
use App\Poker\Player;
use App\Poker\RoomRepository;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PokerRoomTest extends TestCase
{
    private string $code;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $location = $this->as('host')->post('/create-room', ['name' => '主持人'])->headers->get('Location');
        $this->code = basename($location);
    }

    private function as(string $who): static
    {
        return $this->withCredentials()->withCookie(Player::COOKIE, "token-{$who}");
    }

    private function id(string $who): string
    {
        return (new Player("token-{$who}"))->memberId($this->code);
    }

    private function joinRoom(string $who, bool $spectator = false): void
    {
        $this->as($who)->post("/room/{$this->code}/join", ['name' => $who, 'spectator' => $spectator])
            ->assertRedirect("/room/{$this->code}");
    }

    private function api(string $who, string $method, string $path = '', array $data = []): TestResponse
    {
        return $this->as($who)->json($method, "/api/rooms/{$this->code}{$path}", $data);
    }

    public function test_votes_stay_secret_until_reveal(): void
    {
        $this->joinRoom('amy');
        $this->api('amy', 'POST', '/vote', ['card' => '13'])->assertOk()->assertJsonPath('me.vote', '13');

        $seen = $this->api('host', 'GET')->assertOk();
        $seen->assertJsonPath('state.members.1.voted', true)
            ->assertJsonPath('state.members.1.vote', null)
            ->assertJsonPath('state.stats', null)
            ->assertJsonPath('me.vote', null);

        $this->api('host', 'POST', '/reveal')->assertOk()
            ->assertJsonPath('state.members.1.vote', '13')
            ->assertJsonPath('state.stats.average', 13);
    }

    public function test_broadcast_never_contains_votes_before_reveal(): void
    {
        Event::fake([RoomUpdated::class]);
        $this->api('host', 'POST', '/vote', ['card' => '8'])->assertOk();

        Event::assertDispatched(RoomUpdated::class, function (RoomUpdated $event) {
            $state = $event->broadcastWith()['state'];

            return $state['members'][0]['voted'] === true
                && $state['members'][0]['vote'] === null
                && ! str_contains(json_encode($state), 'host_key');
        });
    }

    public function test_large_rooms_broadcast_only_a_version(): void
    {
        $this->api('host', 'POST', '/items', ['titles' => implode("\n", array_fill(0, 100, str_repeat('估', 50)))])->assertOk();

        $payload = (new RoomUpdated(app(RoomRepository::class)->find($this->code)))->broadcastWith();
        $this->assertNull($payload['state']);
        $this->assertIsInt($payload['version']);
    }

    public function test_outsiders_cannot_read_or_act(): void
    {
        $this->api('stranger', 'GET')->assertForbidden();
        $this->api('stranger', 'POST', '/vote', ['card' => '5'])->assertForbidden();
        $this->api('stranger', 'GET', '/export')->assertForbidden();
    }

    public function test_only_the_host_can_control_the_room(): void
    {
        $this->joinRoom('amy');
        $this->api('amy', 'POST', '/vote', ['card' => '5']);

        $this->api('amy', 'POST', '/reveal')->assertForbidden();
        $this->api('amy', 'POST', '/restart')->assertForbidden();
        $this->api('amy', 'POST', '/next')->assertForbidden();
        $this->api('amy', 'PUT', '/settings', ['auto_reveal' => true])->assertForbidden();
        $this->api('amy', 'POST', '/items', ['titles' => 'x'])->assertForbidden();
        $this->api('amy', 'DELETE', '/members/'.$this->id('host'))->assertForbidden();
        $this->api('amy', 'GET')->assertJsonPath('me.host_key', null);
    }

    public function test_host_key_moves_hosting_to_another_device(): void
    {
        $key = $this->api('host', 'GET')->json('me.host_key');

        $this->as('phone')->post('/join-host', ['host_room_code' => $this->code, 'host_key' => 'WRONG'])
            ->assertSessionHasErrors('host_key');
        $this->as('phone')->post('/join-host', ['host_room_code' => strtolower($this->code), 'host_key' => strtolower($key)])
            ->assertRedirect("/room/{$this->code}");

        $this->api('phone', 'GET')->assertJsonPath('me.is_host', true)->assertJsonCount(1, 'state.members');
        $this->api('host', 'GET')->assertForbidden();
    }

    public function test_vote_can_be_cancelled_and_invalid_cards_are_rejected(): void
    {
        $this->api('host', 'POST', '/vote', ['card' => '0'])->assertJsonPath('me.vote', '0');
        $this->api('host', 'POST', '/vote', ['card' => null])->assertJsonPath('me.vote', null);
        $this->api('host', 'POST', '/vote', ['card' => '999'])->assertStatus(409);
        $this->api('host', 'POST', '/reveal')->assertStatus(409);
    }

    public function test_host_can_reveal_without_everyone_and_votes_lock(): void
    {
        $this->joinRoom('amy');
        $this->api('host', 'POST', '/vote', ['card' => '3']);
        $this->api('host', 'POST', '/reveal')->assertOk();
        $this->api('amy', 'POST', '/vote', ['card' => '5'])->assertStatus(409);
    }

    public function test_auto_reveal_ignores_spectators(): void
    {
        $this->joinRoom('amy');
        $this->joinRoom('bob', spectator: true);
        $this->api('host', 'PUT', '/settings', ['auto_reveal' => true])->assertOk();

        $this->api('bob', 'POST', '/vote', ['card' => '5'])->assertStatus(409);
        $this->api('host', 'POST', '/vote', ['card' => '5'])->assertJsonPath('state.status', 'voting');
        $this->api('amy', 'POST', '/vote', ['card' => '5'])->assertJsonPath('state.status', 'revealed');
    }

    public function test_items_are_estimated_in_order_and_exported(): void
    {
        $this->api('host', 'POST', '/items', ['titles' => "登入頁\n\n  =SUM(A1)  \n結帳"])->assertJsonCount(3, 'state.items');
        $this->api('host', 'POST', '/vote', ['card' => '5']);
        $this->api('host', 'POST', '/reveal');

        $state = $this->api('host', 'POST', '/next', ['estimate' => '5'])->assertOk()->json('state');
        $this->assertSame('5', $state['items'][0]['estimate']);
        $this->assertSame($state['items'][1]['id'], $state['current_item']);
        $this->assertSame('voting', $state['status']);
        $this->assertFalse($state['members'][0]['voted']);

        $csv = $this->api('host', 'GET', '/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('登入頁,5', $csv);
        $this->assertStringContainsString("'=SUM(A1)", $csv);
    }

    public function test_changing_the_deck_clears_votes(): void
    {
        $this->api('host', 'POST', '/vote', ['card' => '5']);
        $this->api('host', 'PUT', '/settings', ['cards' => ['S', 'M', 'L']])
            ->assertJsonPath('state.cards', ['S', 'M', 'L'])
            ->assertJsonPath('state.members.0.voted', false);
    }

    public function test_same_browser_keeps_its_seat_and_names_stay_unique(): void
    {
        $this->joinRoom('amy');
        $this->api('amy', 'POST', '/vote', ['card' => '8']);
        $this->as('amy')->get("/room/{$this->code}")->assertOk()
            ->assertInertia(fn ($page) => $page->component('PlanningPoker/Room')->where('me.vote', '8'));

        $this->as('other')->post("/room/{$this->code}/join", ['name' => 'amy']);
        $this->api('host', 'GET')->assertJsonPath('state.members.2.name', 'amy (2)');
    }

    public function test_removed_member_loses_access(): void
    {
        $this->joinRoom('amy');
        $this->api('host', 'DELETE', '/members/'.$this->id('amy'))->assertJsonCount(1, 'state.members');
        $this->api('amy', 'GET')->assertForbidden();
    }

    public function test_unknown_room_returns_home_and_old_host_url_redirects(): void
    {
        $this->as('amy')->get('/room/NOPE')->assertRedirect('/');
        $this->as('host')->get("/host/{$this->code}")->assertRedirect("/room/{$this->code}");
    }

    public function test_websocket_channel_is_members_only(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'k',
            'broadcasting.connections.reverb.secret' => 's', 'broadcasting.connections.reverb.app_id' => '1',
            'broadcasting.connections.reverb.options.host' => 'localhost']);
        require base_path('routes/channels.php');

        $body = ['socket_id' => '1.1', 'channel_name' => "presence-room.{$this->code}"];
        $ok = $this->as('host')->postJson('/broadcasting/auth', $body)->assertOk();
        $this->assertStringContainsString($this->id('host'), $ok->json('channel_data'));
        $this->assertStringNotContainsString('token-host', $ok->getContent());

        $this->app['auth']->forgetGuards();
        $this->as('stranger')->postJson('/broadcasting/auth', $body)->assertForbidden();
    }
}

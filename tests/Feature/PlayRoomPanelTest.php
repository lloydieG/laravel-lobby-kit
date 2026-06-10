<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LloydieG\LaravelLobbyKit\Actions\JoinRoom;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Playing;
use LloydieG\LaravelLobbyKit\Support\ChannelNames;
use Workbench\App\Livewire\PlayRoomPanel;

uses(RefreshDatabase::class);

it('renders the play room panel and lists room players', function () {
    $host = Player::factory()->create(['display_name' => 'Host']);
    $guest = Player::factory()->create(['display_name' => 'Guest']);

    $room = Room::factory()->create(['code' => 'ABCD', 'host_player_id' => $host->id]);
    $room->players()->attach($host, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);
    $room->players()->attach($guest, [
        'is_host' => false,
        'is_connected' => true,
        'turn_order' => 2,
        'joined_at' => now(),
    ]);

    Livewire::test(PlayRoomPanel::class, ['roomCode' => $room->code, 'currentPlayerId' => $host->id])
        ->assertSee('Room ABCD')
        ->assertSee('Host')
        ->assertSee('Guest')
        ->assertSee('Players (2)');
});

it('starts the game from the livewire panel', function () {
    $host = Player::factory()->create();
    $guest = Player::factory()->create();

    $room = Room::factory()->create(['code' => 'WXYZ', 'host_player_id' => $host->id]);
    $room->players()->attach($host, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);
    $room->players()->attach($guest, [
        'is_host' => false,
        'is_connected' => true,
        'turn_order' => 2,
        'joined_at' => now(),
    ]);

    Livewire::test(PlayRoomPanel::class, ['roomCode' => $room->code, 'currentPlayerId' => $host->id])
        ->call('startGame')
        ->assertSee('Game started. Round 1 is live.');

    expect($room->fresh()->state)->toBeInstanceOf(Playing::class)
        ->and($room->fresh()->gameRounds()->count())->toBe(1);
});

it('refreshes the player list after another player joins', function () {
    $host = Player::factory()->create(['display_name' => 'Host']);
    $guest = Player::factory()->create(['display_name' => 'Guest']);
    $newPlayer = Player::factory()->create(['display_name' => 'Newcomer']);

    $room = Room::factory()->create(['code' => 'LIVE', 'host_player_id' => $host->id]);
    $room->players()->attach($host, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);
    $room->players()->attach($guest, [
        'is_host' => false,
        'is_connected' => true,
        'turn_order' => 2,
        'joined_at' => now(),
    ]);

    $panel = Livewire::test(PlayRoomPanel::class, ['roomCode' => $room->code, 'currentPlayerId' => $host->id])
        ->assertSee('Players (2)')
        ->assertDontSee('Newcomer');

    app(JoinRoom::class)->execute($room->code, $newPlayer);

    $panel->call('refreshPanel')
        ->assertSee('Live update received. 3 players in lobby.')
        ->assertSee('Players (3)')
        ->assertSee('Newcomer');
});

it('submits a turn and reflects the submitted status', function () {
    $host = Player::factory()->create();
    $guest = Player::factory()->create();

    $room = Room::factory()->create(['code' => 'TURN', 'host_player_id' => $host->id]);
    $room->players()->attach($host, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);
    $room->players()->attach($guest, [
        'is_host' => false,
        'is_connected' => true,
        'turn_order' => 2,
        'joined_at' => now(),
    ]);

    Livewire::test(PlayRoomPanel::class, ['roomCode' => $room->code, 'currentPlayerId' => $host->id])
        ->call('startGame')
        ->set('choice', 'B')
        ->call('submitTurn')
        ->assertSee('Turn submitted for the current round.')
        ->assertSee('Your turn status:')
        ->assertSee('Submitted')
        ->assertSee('Current picks: A (0) / B (1)');

    $turn = $room->fresh()->currentRound()?->turns()->where('player_id', $host->id)->first();

    expect($turn?->payload)->toBe(['choice' => 'B'])
        ->and($turn?->submitted_at)->not()->toBeNull();
});

it('resolves both registered livewire aliases for the play panel', function () {
    $host = Player::factory()->create(['display_name' => 'Host']);
    $room = Room::factory()->create(['code' => 'ALIA', 'host_player_id' => $host->id]);

    $room->players()->attach($host, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);

    Livewire::test('play-room-panel', ['roomCode' => $room->code, 'currentPlayerId' => $host->id])
        ->assertSee('Room ALIA');

    Livewire::test('workbench.app.livewire.play-room-panel', ['roomCode' => $room->code, 'currentPlayerId' => $host->id])
        ->assertSee('Room ALIA');
});

it('registers presence lifecycle listeners for realtime lobby updates', function () {
    $component = new PlayRoomPanel;
    $component->roomCode = 'LIVE';

    $listenersMethod = new ReflectionMethod(PlayRoomPanel::class, 'getListeners');
    $listenersMethod->setAccessible(true);

    /** @var array<string, string> $listeners */
    $listeners = $listenersMethod->invoke($component);
    $channelName = ChannelNames::roomPresence('LIVE');

    expect($listeners)
        ->toHaveKey("echo-presence:{$channelName},here")
        ->toHaveKey("echo-presence:{$channelName},joining")
        ->toHaveKey("echo-presence:{$channelName},leaving")
        ->toHaveKey("echo-presence:{$channelName},.lobby-kit.player-joined")
        ->toHaveKey("echo-presence:{$channelName},.lobby-kit.round-started")
        ->toHaveKey("echo-presence:{$channelName},.lobby-kit.round-timer-elapsed")
        ->toHaveKey("echo-presence:{$channelName},.lobby-kit.game-finished");
});

it('allows the current player to leave the room and returns to play root', function () {
    $host = Player::factory()->create(['display_name' => 'Host']);
    $room = Room::factory()->create(['code' => 'EXIT', 'host_player_id' => $host->id]);

    $room->players()->attach($host, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);

    Livewire::test('play-room-panel', ['roomCode' => $room->code, 'currentPlayerId' => $host->id])
        ->call('leaveRoom')
        ->assertRedirect('/play');

    expect($room->fresh()->players()->where('player_id', $host->id)->exists())->toBeFalse();
});

it('redirects to play root when the current player is kicked via realtime event', function () {
    $host = Player::factory()->create(['display_name' => 'Host']);
    $guest = Player::factory()->create(['display_name' => 'Guest']);
    $room = Room::factory()->create(['code' => 'KICK', 'host_player_id' => $host->id]);

    $room->players()->attach($host, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);
    $room->players()->attach($guest, [
        'is_host' => false,
        'is_connected' => true,
        'turn_order' => 2,
        'joined_at' => now(),
    ]);

    Livewire::test('play-room-panel', ['roomCode' => $room->code, 'currentPlayerId' => $guest->id])
        ->call('handlePlayerKickedEvent', ['player_id' => $guest->id])
        ->assertRedirect('/play');
});

it('auto-advances to the next round when the server timer has expired', function () {
    $host = Player::factory()->create();
    $guest = Player::factory()->create();

    $room = Room::factory()->create(['code' => 'TIME', 'host_player_id' => $host->id]);
    $room->players()->attach($host, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);
    $room->players()->attach($guest, [
        'is_host' => false,
        'is_connected' => true,
        'turn_order' => 2,
        'joined_at' => now(),
    ]);

    $panel = Livewire::test(PlayRoomPanel::class, ['roomCode' => $room->code, 'currentPlayerId' => $host->id])
        ->call('startGame')
        ->assertSee('Game started. Round 1 is live.');

    $room->fresh()->currentRound()?->update(['ends_at' => now()->subSecond()]);

    $panel->call('tickRoundTimer')
        ->assertSee('Round timer elapsed. Advancing now.');

    expect($room->fresh()->currentRound()?->round_number)->toBe(2);
});

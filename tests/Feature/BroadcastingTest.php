<?php

use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LloydieG\LaravelLobbyKit\Channels\RoomChannel;
use LloydieG\LaravelLobbyKit\Events\GameFinished;
use LloydieG\LaravelLobbyKit\Events\PlayerJoined;
use LloydieG\LaravelLobbyKit\Events\PromptCollectionElapsed;
use LloydieG\LaravelLobbyKit\Events\PromptCollectionStarted;
use LloydieG\LaravelLobbyKit\Events\PromptScenarioSubmitted;
use LloydieG\LaravelLobbyKit\Events\RoundTimerElapsed;
use LloydieG\LaravelLobbyKit\Events\TurnSubmitted;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

uses(RefreshDatabase::class);

it('uses the configured channel prefix for broadcasts', function () {
    config()->set('lobby-kit.channel_prefix', 'presence-lobby-kit.room');

    $room = Room::factory()->create(['code' => 'ABCD']);
    $player = Player::factory()->create();

    $event = new PlayerJoined($room, $player);

    expect($event->broadcastOn()[0]->name)->toBe('presence-lobby-kit.room.ABCD');
});

it('broadcasts gameplay events immediately for realtime UX', function () {
    $room = Room::factory()->create();
    $round = $room->gameRounds()->create([
        'round_number' => 1,
        'started_at' => now(),
    ]);

    expect(new PlayerJoined(Room::factory()->create(), Player::factory()->create()))
        ->toBeInstanceOf(ShouldBroadcastNow::class)
        ->and(new GameFinished(Room::factory()->create(), []))
        ->toBeInstanceOf(ShouldBroadcastNow::class)
        ->and(new PromptCollectionStarted($room, now()->addMinute()->toIso8601String(), 2))
        ->toBeInstanceOf(ShouldBroadcastNow::class)
        ->and(new PromptScenarioSubmitted($room, 1, 1, 2, 0, 2))
        ->toBeInstanceOf(ShouldBroadcastNow::class)
        ->and(new PromptCollectionElapsed($room))
        ->toBeInstanceOf(ShouldBroadcastNow::class)
        ->and(new RoundTimerElapsed($room, $round))
        ->toBeInstanceOf(ShouldBroadcastNow::class);
});

it('broadcasts prompt collection events to the room presence channel', function () {
    $room = Room::factory()->create(['code' => 'IDEA']);

    $started = new PromptCollectionStarted($room, now()->addSeconds(120)->toIso8601String(), 2);
    $submitted = new PromptScenarioSubmitted($room, 42, 1, 2, 0, 3);
    $elapsed = new PromptCollectionElapsed($room);

    expect($started->broadcastOn()[0]->name)
        ->toBe('presence-lobby-kit.room.IDEA')
        ->and($started->broadcastAs())->toBe('lobby-kit.prompt-collection-started')
        ->and($started->broadcastWith()['required_per_player'])->toBe(2)
        ->and($submitted->broadcastAs())->toBe('lobby-kit.prompt-scenario-submitted')
        ->and($submitted->broadcastWith()['player_id'])->toBe(42)
        ->and($elapsed->broadcastAs())->toBe('lobby-kit.prompt-collection-elapsed');
});

it('broadcasts round timer elapsed events to the room presence channel', function () {
    $room = Room::factory()->create(['code' => 'TIME']);
    $round = $room->gameRounds()->create(['round_number' => 1, 'started_at' => now(), 'ends_at' => now()->addSeconds(30)]);

    $event = new RoundTimerElapsed($room, $round);

    expect($event->broadcastOn()[0]->name)
        ->toBe('presence-lobby-kit.room.TIME')
        ->and($event->broadcastAs())->toBe('lobby-kit.round-timer-elapsed')
        ->and($event->broadcastWith()['round_number'])->toBe(1);
});

it('broadcasts turn submitted events to the room presence channel', function () {
    $room = Room::factory()->create(['code' => 'QWER']);
    $round = $room->gameRounds()->create(['round_number' => 1, 'started_at' => now()]);

    $event = new TurnSubmitted($room, $round, 42, ['choice' => 'A']);

    expect($event->broadcastOn()[0]->name)
        ->toBe('presence-lobby-kit.room.QWER')
        ->and($event->broadcastAs())->toBe('lobby-kit.turn-submitted')
        ->and($event->broadcastWith()['player_id'])->toBe(42);
});

it('authorizes room members on the channel with case-insensitive room codes', function () {
    $player = Player::factory()->create(['display_name' => 'Alice']);
    $room = Room::factory()->create(['code' => 'ABCD', 'host_player_id' => $player->id]);
    $room->players()->attach($player, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);

    $payload = app(RoomChannel::class)->join($player, 'abcd');

    expect($payload)
        ->toBeArray()
        ->and($payload['id'])->toBe($player->id)
        ->and($payload['name'])->toBe('Alice')
        ->and($payload['is_host'])->toBeTrue();
});

it('rejects channel authorization for players not in the room', function () {
    $member = Player::factory()->create();
    $outsider = Player::factory()->create();
    $room = Room::factory()->create(['code' => 'ABCD', 'host_player_id' => $member->id]);
    $room->players()->attach($member, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);

    expect(app(RoomChannel::class)->join($outsider, 'ABCD'))->toBeFalse();
});

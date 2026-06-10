<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\GameRoundTurn;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\Models\RoomPlayer;
use LloydieG\LaravelLobbyKit\States\Finished;
use LloydieG\LaravelLobbyKit\States\Playing;
use LloydieG\LaravelLobbyKit\States\Waiting;
use Spatie\ModelStates\Exceptions\TransitionNotFound;

uses(RefreshDatabase::class);

// --- Player ---

it('creates a player via factory', function () {
    $player = Player::factory()->create();

    expect($player)
        ->toBeInstanceOf(Player::class)
        ->token->toHaveLength(64)
        ->display_name->not->toBeNull();
});

it('casts player metadata to array', function () {
    $player = Player::factory()->create([
        'metadata' => ['avatar' => 'bear', 'colour' => '#ff0000'],
    ]);

    expect($player->fresh()->metadata)
        ->toBeArray()
        ->toHaveKey('avatar', 'bear');
});

it('uses config-prefixed table for players', function () {
    $player = new Player;

    expect($player->getTable())->toBe('lobby_kit_players');
});

// --- Room ---

it('creates a room with a host player via factory', function () {
    $room = Room::factory()->create();

    expect($room)
        ->toBeInstanceOf(Room::class)
        ->code->toHaveLength(4)
        ->host_player_id->not->toBeNull();

    expect($room->hostPlayer)->toBeInstanceOf(Player::class);
});

it('defaults room state to waiting', function () {
    $room = Room::factory()->create();

    expect($room->state)->toBeInstanceOf(Waiting::class);
});

it('uses config-prefixed table for rooms', function () {
    $room = new Room;

    expect($room->getTable())->toBe('lobby_kit_rooms');
});

it('casts room settings to array', function () {
    $room = Room::factory()->create([
        'settings' => ['timer' => 30, 'rounds' => 5],
    ]);

    expect($room->fresh()->settings)
        ->toBeArray()
        ->toHaveKey('timer', 30);
});

// --- Room-Player Relationships ---

it('attaches players to a room via the pivot', function () {
    $room = Room::factory()->create();
    $player = Player::factory()->create();

    $room->players()->attach($player, [
        'is_host' => false,
        'is_connected' => true,
        'joined_at' => now(),
    ]);

    expect($room->players)->toHaveCount(1);
    expect($room->players->first()->id)->toBe($player->id);
});

it('creates a room with players using factory helper', function () {
    $room = Room::factory()->withPlayers(4)->create();

    expect($room->players)->toHaveCount(4);
});

it('filters connected players', function () {
    $room = Room::factory()->create();
    $connected = Player::factory()->create();
    $disconnected = Player::factory()->create();

    $room->players()->attach($connected, [
        'is_host' => false,
        'is_connected' => true,
        'joined_at' => now(),
    ]);

    $room->players()->attach($disconnected, [
        'is_host' => false,
        'is_connected' => false,
        'joined_at' => now(),
    ]);

    expect($room->connectedPlayers)->toHaveCount(1);
    expect($room->connectedPlayers->first()->id)->toBe($connected->id);
});

it('accesses player rooms via belongsToMany', function () {
    $player = Player::factory()->create();
    $room = Room::factory()->create();

    $room->players()->attach($player, [
        'is_host' => true,
        'is_connected' => true,
        'joined_at' => now(),
    ]);

    expect($player->rooms)->toHaveCount(1);
    expect((bool) $player->rooms->first()->pivot->is_host)->toBeTrue();
});

// --- RoomPlayer Pivot Model ---

it('creates a room player via factory', function () {
    $roomPlayer = RoomPlayer::factory()->create();

    expect($roomPlayer)
        ->toBeInstanceOf(RoomPlayer::class)
        ->is_connected->toBeTrue()
        ->is_host->toBeFalse();
});

it('casts room player booleans correctly', function () {
    $roomPlayer = RoomPlayer::factory()->asHost()->create();

    expect($roomPlayer->is_host)->toBeTrue();
    expect($roomPlayer->is_connected)->toBeTrue();
});

// --- GameRound ---

it('creates a game round via factory', function () {
    $round = GameRound::factory()->create();

    expect($round)
        ->toBeInstanceOf(GameRound::class)
        ->round_number->toBe(1)
        ->status->toBe('pending');
});

it('relates game round to room', function () {
    $room = Room::factory()->create();
    $round = GameRound::factory()->create(['room_id' => $room->id]);

    expect($round->room->id)->toBe($room->id);
    expect($room->gameRounds)->toHaveCount(1);
});

it('reports completion status correctly', function () {
    $pending = GameRound::factory()->create();
    $finished = GameRound::factory()->finished()->create();

    expect($pending->isComplete())->toBeFalse();
    expect($finished->isComplete())->toBeTrue();
});

// --- GameRoundTurn ---

it('creates a game round turn via factory', function () {
    $turn = GameRoundTurn::factory()->create();

    expect($turn)
        ->toBeInstanceOf(GameRoundTurn::class)
        ->submitted_at->toBeNull();
});

it('creates a submitted turn via factory', function () {
    $turn = GameRoundTurn::factory()->submitted()->create();

    expect($turn->isSubmitted())->toBeTrue();
    expect($turn->payload)->toBeArray();
});

it('relates turn to game round and player', function () {
    $round = GameRound::factory()->create();
    $player = Player::factory()->create();
    $turn = GameRoundTurn::factory()->create([
        'game_round_id' => $round->id,
        'player_id' => $player->id,
    ]);

    expect($turn->gameRound->id)->toBe($round->id);
    expect($turn->player->id)->toBe($player->id);
    expect($round->turns)->toHaveCount(1);
});

// --- State Machines ---

it('transitions room from waiting to playing', function () {
    $room = Room::factory()->create();

    $room->state->transitionTo(Playing::class);

    expect($room->fresh()->state)->toBeInstanceOf(Playing::class);
});

it('transitions room from playing to finished', function () {
    $room = Room::factory()->create(['state' => Playing::class]);

    $room->state->transitionTo(Finished::class);

    expect($room->fresh()->state)->toBeInstanceOf(Finished::class);
});

it('allows rematch transition from finished to waiting', function () {
    $room = Room::factory()->create(['state' => Finished::class]);

    $room->state->transitionTo(Waiting::class);

    expect($room->fresh()->state)->toBeInstanceOf(Waiting::class);
});

it('rejects invalid state transitions', function () {
    $room = Room::factory()->create(['state' => Playing::class]);

    $room->state->transitionTo(Waiting::class);
})->throws(TransitionNotFound::class);

it('exposes canJoin behaviour on states', function () {
    expect(new Waiting(new Room))->canJoin()->toBeTrue();
    expect(new Playing(new Room))->canJoin()->toBeFalse();
    expect(new Finished(new Room))->canJoin()->toBeFalse();
});

it('exposes canStart behaviour on states', function () {
    expect(new Waiting(new Room))->canStart()->toBeTrue();
    expect(new Playing(new Room))->canStart()->toBeFalse();
    expect(new Finished(new Room))->canStart()->toBeFalse();
});

// --- Hosted Rooms ---

it('accesses hosted rooms from a player', function () {
    $player = Player::factory()->create();
    Room::factory()->create(['host_player_id' => $player->id]);
    Room::factory()->create(['host_player_id' => $player->id]);

    expect($player->hostedRooms)->toHaveCount(2);
});

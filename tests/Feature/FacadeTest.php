<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use LloydieG\LaravelLobbyKit\Facades\LaravelLobbyKit;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\States\Playing;
use LloydieG\LaravelLobbyKit\Testing\FakeGameEngine;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Event::fake();
});
it('creates and joins a room through the facade API', function () {
    $host = Player::factory()->create(['display_name' => null]);
    $joiner = Player::factory()->create(['display_name' => null]);
    $room = LaravelLobbyKit::createRoom($host, 'Host');
    $joinedRoom = LaravelLobbyKit::joinRoom($room->code, $joiner, 'Joiner');
    expect($joinedRoom->id)->toBe($room->id)
        ->and($room->fresh()->players)->toHaveCount(2)
        ->and($host->fresh()->display_name)->toBe('Host')
        ->and($joiner->fresh()->display_name)->toBe('Joiner');
});
it('starts and completes a game round through the facade API', function () {
    $host = Player::factory()->create();
    $joiner = Player::factory()->create();
    $room = LaravelLobbyKit::createRoom($host);
    LaravelLobbyKit::joinRoom($room->code, $joiner);
    $engine = new FakeGameEngine;
    $round = LaravelLobbyKit::startGame($room, $engine, $host);
    expect($room->fresh()->state)->toBeInstanceOf(Playing::class)
        ->and($round->round_number)->toBe(1);
    $engine->gameShouldEnd = true;
    $engine->scores = [$host->id => 10, $joiner->id => 5];
    LaravelLobbyKit::completeRound($room->fresh(), $engine, $round->fresh());
    expect($round->fresh()->finished_at)->not->toBeNull();
});
it('supports host moderation actions through the facade API', function () {
    $host = Player::factory()->create();
    $target = Player::factory()->create();
    $room = LaravelLobbyKit::createRoom($host);
    LaravelLobbyKit::joinRoom($room->code, $target);
    LaravelLobbyKit::kick($room->fresh(), $target, $host);
    expect($room->fresh()->players()->where('player_id', $target->id)->exists())->toBeFalse();
});
it('allows players to leave through the facade API', function () {
    $host = Player::factory()->create();
    $guest = Player::factory()->create();
    $room = LaravelLobbyKit::createRoom($host);
    LaravelLobbyKit::joinRoom($room->code, $guest);
    LaravelLobbyKit::leaveRoom($room->fresh(), $guest);
    expect($room->fresh()->players()->where('player_id', $guest->id)->exists())->toBeFalse();
});

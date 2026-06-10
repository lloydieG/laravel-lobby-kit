<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use LloydieG\LaravelLobbyKit\Channels\RoomChannel;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

uses(RefreshDatabase::class);

it('authorizes broadcasting auth for room members', function () {
    $player = Player::factory()->create(['display_name' => 'Host']);

    $room = Room::factory()->create(['code' => 'ABCD', 'host_player_id' => $player->id]);

    $room->players()->attach($player, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);

    $payload = app(RoomChannel::class)->join($player, 'ABCD');

    expect($payload)->toBeArray()
        ->and($payload['id'])->toBe($player->id)
        ->and($payload['name'])->toBe('Host')
        ->and($payload['is_host'])->toBeTrue();
});

it('rejects broadcasting auth for outsiders', function () {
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

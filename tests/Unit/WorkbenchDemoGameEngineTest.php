<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use Workbench\App\Support\WorkbenchDemoGameEngine;

uses(RefreshDatabase::class);

it('creates a rich would-you-rather round payload with labels', function () {
    $host = Player::factory()->create();
    $guest = Player::factory()->create();

    $room = Room::factory()->create(['host_player_id' => $host->id]);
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

    $engine = new WorkbenchDemoGameEngine;
    $round = $engine->startRound($room, 1);

    expect($round->payload)->toMatchArray([
        'prompt' => 'Would you rather only whisper or only shout for a day?',
        'options' => [
            'A' => 'Whisper only',
            'B' => 'Shout only',
        ],
    ])
        ->and($round->turns()->count())->toBe(2)
        ->and($round->ends_at)->not->toBeNull();
});

it('awards higher points to players matching the majority choice', function () {
    $host = Player::factory()->create();
    $guest = Player::factory()->create();
    $third = Player::factory()->create();

    $room = Room::factory()->create(['host_player_id' => $host->id]);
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
    $room->players()->attach($third, [
        'is_host' => false,
        'is_connected' => true,
        'turn_order' => 3,
        'joined_at' => now(),
    ]);

    $engine = new WorkbenchDemoGameEngine;
    $round = $engine->startRound($room, 1);

    $engine->submitTurn($round, $host->id, ['choice' => 'A']);
    $engine->submitTurn($round, $guest->id, ['choice' => 'A']);
    $engine->submitTurn($round, $third->id, ['choice' => 'B']);

    $scores = $engine->calculateScores($round->fresh('turns'));

    expect($scores[$host->id])->toBe(2)
        ->and($scores[$guest->id])->toBe(2)
        ->and($scores[$third->id])->toBe(1);
});

it('uses room custom prompts and custom option keys when provided', function () {
    $host = Player::factory()->create();
    $guest = Player::factory()->create();

    $room = Room::factory()->create([
        'host_player_id' => $host->id,
        'settings' => [
            'custom_prompts' => [
                [
                    'prompt' => 'Which creation-phase idea should we play first?',
                    'options' => [
                        'X' => 'Zombie office simulator',
                        'Y' => 'Space pirate karaoke',
                    ],
                ],
            ],
        ],
    ]);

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

    $engine = new WorkbenchDemoGameEngine;
    $round = $engine->startRound($room, 1);

    $engine->submitTurn($round, $host->id, ['choice' => 'X']);
    $engine->submitTurn($round, $guest->id, ['choice' => 'Y']);
    $scores = $engine->calculateScores($round->fresh('turns'));

    expect($round->payload)->toMatchArray([
        'prompt' => 'Which creation-phase idea should we play first?',
        'options' => [
            'X' => 'Zombie office simulator',
            'Y' => 'Space pirate karaoke',
        ],
    ])
        ->and($scores[$host->id])->toBe(2)
        ->and($scores[$guest->id])->toBe(2);
});

it('parses string custom prompts into A/B options for creation-phase submissions', function () {
    $host = Player::factory()->create();
    $guest = Player::factory()->create();

    $room = Room::factory()->create([
        'host_player_id' => $host->id,
        'settings' => [
            'custom_prompts' => [
                'Be able to fly or be invisible?',
            ],
        ],
    ]);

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

    $engine = new WorkbenchDemoGameEngine;
    $round = $engine->startRound($room, 1);

    expect($round->payload)->toMatchArray([
        'prompt' => 'Be able to fly or be invisible?',
        'options' => [
            'A' => 'Be able to fly',
            'B' => 'be invisible',
        ],
    ]);
});

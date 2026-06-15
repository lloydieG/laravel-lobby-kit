<?php

use Illuminate\Support\Facades\Event;
use LloydieG\LaravelLobbyKit\Actions\AdvanceExpiredRound;
use LloydieG\LaravelLobbyKit\Actions\AdvancePromptCollection;
use LloydieG\LaravelLobbyKit\Actions\AdvanceSubmittedRound;
use LloydieG\LaravelLobbyKit\Actions\CompleteRound;
use LloydieG\LaravelLobbyKit\Actions\CreateRoom;
use LloydieG\LaravelLobbyKit\Actions\JoinRoom;
use LloydieG\LaravelLobbyKit\Actions\KickPlayer;
use LloydieG\LaravelLobbyKit\Actions\LeaveRoom;
use LloydieG\LaravelLobbyKit\Actions\StartGame;
use LloydieG\LaravelLobbyKit\Actions\SubmitPromptScenario;
use LloydieG\LaravelLobbyKit\Events\GameFinished;
use LloydieG\LaravelLobbyKit\Events\PlayerJoined;
use LloydieG\LaravelLobbyKit\Events\PlayerKicked;
use LloydieG\LaravelLobbyKit\Events\PlayerLeft;
use LloydieG\LaravelLobbyKit\Events\PromptCollectionElapsed;
use LloydieG\LaravelLobbyKit\Events\PromptCollectionStarted;
use LloydieG\LaravelLobbyKit\Events\PromptScenarioSubmitted;
use LloydieG\LaravelLobbyKit\Events\RoundFinished;
use LloydieG\LaravelLobbyKit\Events\RoundStarted;
use LloydieG\LaravelLobbyKit\Events\RoundTimerElapsed;
use LloydieG\LaravelLobbyKit\Exceptions\GameAlreadyStartedException;
use LloydieG\LaravelLobbyKit\Exceptions\InsufficientPlayersException;
use LloydieG\LaravelLobbyKit\Exceptions\NotHostException;
use LloydieG\LaravelLobbyKit\Exceptions\PlayerAlreadyInRoomException;
use LloydieG\LaravelLobbyKit\Exceptions\PlayerNotInRoomException;
use LloydieG\LaravelLobbyKit\Exceptions\RoomFullException;
use LloydieG\LaravelLobbyKit\Exceptions\RoomNotFoundException;
use LloydieG\LaravelLobbyKit\Exceptions\RoundCannotBeCompletedException;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Finished;
use LloydieG\LaravelLobbyKit\States\Playing;
use LloydieG\LaravelLobbyKit\States\Waiting;
use LloydieG\LaravelLobbyKit\Testing\FakeGameEngine;
use Workbench\App\Support\WorkbenchDemoGameEngine;

// --- CreateRoom ---

it('creates a room with the player as host', function () {
    $player = Player::factory()->create(['display_name' => 'Host']);

    $room = app(CreateRoom::class)->execute($player);

    expect($room)->toBeInstanceOf(Room::class)
        ->and($room->host_player_id)->toBe($player->id)
        ->and($room->code)->toHaveLength((int) config('lobby-kit.room_code_length', 4))
        ->and($room->state)->toBeInstanceOf(Waiting::class)
        ->and($room->players)->toHaveCount(1)
        ->and((bool) $room->players->first()->pivot->is_host)->toBeTrue();
});

it('sets display name when creating a room', function () {
    $player = Player::factory()->create(['display_name' => null]);

    app(CreateRoom::class)->execute($player, 'NewName');

    expect($player->fresh()->display_name)->toBe('NewName');
});

// --- JoinRoom ---

it('allows a player to join a room by code', function () {
    Event::fake([PlayerJoined::class]);

    $host = Player::factory()->create();
    $room = Room::factory()->create(['code' => 'ABCD', 'host_player_id' => $host->id]);
    $room->players()->attach($host, [
        'is_host' => true, 'is_connected' => true, 'turn_order' => 1, 'joined_at' => now(),
    ]);
    $player = Player::factory()->create();

    $result = app(JoinRoom::class)->execute('ABCD', $player);

    expect($result->id)->toBe($room->id)
        ->and($room->fresh()->players)->toHaveCount(2); // host + joiner

    Event::assertDispatched(PlayerJoined::class, function ($event) use ($room, $player) {
        return $event->room->id === $room->id && $event->player->id === $player->id;
    });
});

it('joins a room with case-insensitive code', function () {
    Event::fake([PlayerJoined::class]);

    $room = Room::factory()->create(['code' => 'WXYZ']);
    $player = Player::factory()->create();

    $result = app(JoinRoom::class)->execute('wxyz', $player);

    expect($result->id)->toBe($room->id);
});

it('throws RoomNotFoundException for invalid code', function () {
    $player = Player::factory()->create();

    app(JoinRoom::class)->execute('ZZZZ', $player);
})->throws(RoomNotFoundException::class);

it('throws RoomFullException when room is at capacity', function () {
    $host = Player::factory()->create();
    $room = Room::factory()->create([
        'host_player_id' => $host->id,
        'max_players' => 2,
    ]);
    $room->players()->attach($host, [
        'is_host' => true,
        'is_connected' => true,
        'turn_order' => 1,
        'joined_at' => now(),
    ]);

    $player2 = Player::factory()->create();
    $room->players()->attach($player2, [
        'is_host' => false,
        'is_connected' => true,
        'turn_order' => 2,
        'joined_at' => now(),
    ]);

    $player3 = Player::factory()->create();

    app(JoinRoom::class)->execute($room->code, $player3);
})->throws(RoomFullException::class);

it('throws GameAlreadyStartedException when game is playing', function () {
    $room = Room::factory()->create();
    $room->state->transitionTo(Playing::class);

    $player = Player::factory()->create();

    app(JoinRoom::class)->execute($room->code, $player);
})->throws(GameAlreadyStartedException::class);

it('throws PlayerAlreadyInRoomException when joining a room twice', function () {
    $host = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);
    $player = Player::factory()->create();

    $room->players()->attach($player, [
        'is_host' => false, 'is_connected' => true, 'turn_order' => 2, 'joined_at' => now(),
    ]);

    app(JoinRoom::class)->execute($room->code, $player);
})->throws(PlayerAlreadyInRoomException::class);

// --- LeaveRoom ---

it('allows a player to leave a room', function () {
    Event::fake([PlayerLeft::class]);

    $host = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);
    $player = Player::factory()->create();

    $room->players()->attach($host, [
        'is_host' => true, 'is_connected' => true, 'turn_order' => 1, 'joined_at' => now(),
    ]);
    $room->players()->attach($player, [
        'is_host' => false, 'is_connected' => true, 'turn_order' => 2, 'joined_at' => now(),
    ]);

    app(LeaveRoom::class)->execute($room, $player);

    expect($room->fresh()->players)->toHaveCount(1);

    Event::assertDispatched(PlayerLeft::class);
});

it('throws PlayerNotInRoomException when leaving a room the player is not in', function () {
    $room = Room::factory()->create();
    $player = Player::factory()->create();

    app(LeaveRoom::class)->execute($room, $player);
})->throws(PlayerNotInRoomException::class);

it('allows reconnecting mid-round and preserves previous score history', function () {
    $host = Player::factory()->create();
    $guest = Player::factory()->create();

    $room = Room::factory()->create(['code' => 'REJO', 'host_player_id' => $host->id]);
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

    $room->state->transitionTo(Playing::class);
    $engine = new WorkbenchDemoGameEngine;

    $firstRound = $engine->startRound($room, 1);
    $engine->submitTurn($firstRound, $host->id, ['choice' => 'A']);
    $engine->submitTurn($firstRound, $guest->id, ['choice' => 'A']);
    $firstRound->turns()->where('player_id', $guest->id)->update(['score' => 2]);
    $firstRound->update(['finished_at' => now()]);

    $secondRound = $engine->startRound($room, 2);

    app(LeaveRoom::class)->execute($room->fresh(), $guest);

    $roomPlayerTable = config('lobby-kit.table_prefix', 'lobby_kit_').'room_players';

    expect($room->players()->count())->toBe(2)
        ->and((bool) $room->players()->where('player_id', $guest->id)->first()?->pivot->is_connected)->toBeFalse();

    $rejoinedRoom = app(JoinRoom::class)->execute($room->code, $guest);
    $secondRound = $secondRound->fresh('turns');
    $engine->submitTurn($secondRound, $guest->id, ['choice' => 'B']);

    $latestMembership = $rejoinedRoom->fresh()->players()->where("{$roomPlayerTable}.player_id", $guest->id)->first();
    $guestTurn = $secondRound->turns()->where('player_id', $guest->id)->first();
    $firstRoundScore = $firstRound->fresh()->turns()->where('player_id', $guest->id)->value('score');

    expect($latestMembership)->not->toBeNull()
        ->and((bool) $latestMembership?->pivot->is_connected)->toBeTrue()
        ->and($guestTurn?->submitted_at)->not->toBeNull()
        ->and($firstRoundScore)->toBe(2);
});

// --- KickPlayer ---

it('allows the host to kick a player', function () {
    Event::fake([PlayerKicked::class]);

    $host = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);
    $target = Player::factory()->create();

    $room->players()->attach($host, [
        'is_host' => true, 'is_connected' => true, 'turn_order' => 1, 'joined_at' => now(),
    ]);
    $room->players()->attach($target, [
        'is_host' => false, 'is_connected' => true, 'turn_order' => 2, 'joined_at' => now(),
    ]);

    app(KickPlayer::class)->execute($room, $target, $host);

    expect($room->fresh()->players)->toHaveCount(1);

    Event::assertDispatched(PlayerKicked::class);
});

it('throws NotHostException when non-host tries to kick', function () {
    $host = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);
    $player = Player::factory()->create();
    $target = Player::factory()->create();

    $room->players()->attach($target, [
        'is_host' => false, 'is_connected' => true, 'turn_order' => 2, 'joined_at' => now(),
    ]);

    app(KickPlayer::class)->execute($room, $target, $player);
})->throws(NotHostException::class);

// --- StartGame ---

it('starts a game and transitions room to playing', function () {
    Event::fake([RoundStarted::class]);

    $host = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);
    $player2 = Player::factory()->create();

    $room->players()->attach($host, [
        'is_host' => true, 'is_connected' => true, 'turn_order' => 1, 'joined_at' => now(),
    ]);
    $room->players()->attach($player2, [
        'is_host' => false, 'is_connected' => true, 'turn_order' => 2, 'joined_at' => now(),
    ]);

    $engine = new FakeGameEngine;
    $round = app(StartGame::class)->execute($room, $engine, $host);

    expect($room->fresh()->state)->toBeInstanceOf(Playing::class)
        ->and($round->round_number)->toBe(1)
        ->and($round->room_id)->toBe($room->id);

    Event::assertDispatched(RoundStarted::class);
});

it('throws NotHostException when non-host tries to start', function () {
    $host = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);
    $nonHost = Player::factory()->create();

    app(StartGame::class)->execute($room, new FakeGameEngine, $nonHost);
})->throws(NotHostException::class);

it('throws InsufficientPlayersException with too few players', function () {
    $host = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);

    $room->players()->attach($host, [
        'is_host' => true, 'is_connected' => true, 'turn_order' => 1, 'joined_at' => now(),
    ]);

    app(StartGame::class)->execute($room, new FakeGameEngine, $host);
})->throws(InsufficientPlayersException::class);

it('starts prompt collection instead of round one for engines that require creation input', function () {
    Event::fake([PromptCollectionStarted::class, RoundStarted::class]);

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

    $round = app(StartGame::class)->execute($room, new WorkbenchDemoGameEngine, $host);

    expect($round)->toBeNull()
        ->and($room->fresh()->settings['phase'])->toBe('prompt_collection')
        ->and($room->fresh()->gameRounds()->count())->toBe(0);

    Event::assertDispatched(PromptCollectionStarted::class);
    Event::assertNotDispatched(RoundStarted::class);
});

it('preserves existing room settings while clearing stale game results on start', function () {
    $host = Player::factory()->create();
    $guest = Player::factory()->create();
    $room = Room::factory()->create([
        'host_player_id' => $host->id,
        'settings' => [
            'maxRounds' => 3,
            'round_timer_seconds' => 15,
            'custom_prompts' => [['prompt' => 'custom prompt', 'options' => ['A' => 'A', 'B' => 'B']]],
            'final_results' => [['player_id' => 999, 'total_score' => 10, 'rank' => 1]],
            'winner_player_id' => 999,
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

    app(StartGame::class)->execute($room, new WorkbenchDemoGameEngine, $host);

    $settings = $room->fresh()->settings;

    expect($settings['round_timer_seconds'])->toBe(15)
        ->and($settings['maxRounds'])->toBe(3)
        ->and($settings['custom_prompts'])->toHaveCount(1)
        ->and($settings)->not->toHaveKey('final_results')
        ->and($settings)->not->toHaveKey('winner_player_id');
});

it('starts round one once all players submit required creation prompts', function () {
    Event::fake([PromptCollectionStarted::class, PromptScenarioSubmitted::class, RoundStarted::class]);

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
    app(StartGame::class)->execute($room, $engine, $host);

    expect(app(SubmitPromptScenario::class)->execute($room->fresh(), $engine, $host, 'be invisible', 'fly'))->toBeFalse();
    expect(app(SubmitPromptScenario::class)->execute($room->fresh(), $engine, $host, 'live in snow', 'live in desert'))->toBeFalse();
    expect(app(SubmitPromptScenario::class)->execute($room->fresh(), $engine, $guest, 'never sleep', 'never eat sugar'))->toBeFalse();

    $advanced = app(SubmitPromptScenario::class)->execute($room->fresh(), $engine, $guest, 'free travel forever', 'free food forever');

    expect($advanced)->toBeTrue()
        ->and($room->fresh()->settings['phase'])->toBe('rounds')
        ->and($room->fresh()->currentRound()?->round_number)->toBe(1);

    Event::assertDispatched(PromptScenarioSubmitted::class);
    Event::assertDispatched(RoundStarted::class, fn ($event) => $event->round->round_number === 1);
});

it('accepts prompt submissions with three or more options for game-agnostic flows', function () {
    Event::fake([PromptCollectionStarted::class, PromptScenarioSubmitted::class, RoundStarted::class]);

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
    app(StartGame::class)->execute($room, $engine, $host);

    expect(app(SubmitPromptScenario::class)->executeWithOptions(
        room: $room->fresh(),
        engine: $engine,
        player: $host,
        options: [
            'X' => 'Play stealth',
            'Y' => 'Play chaos',
            'Z' => 'Play diplomacy',
        ],
        prompt: 'How should this round be played?',
    ))->toBeFalse();

    expect(app(SubmitPromptScenario::class)->executeWithOptions(
        room: $room->fresh(),
        engine: $engine,
        player: $host,
        options: [
            'A' => 'Use emojis only',
            'B' => 'Use one-word clues',
            'C' => 'Use rhymes only',
        ],
        prompt: 'Pick one communication mode',
    ))->toBeFalse();

    expect(app(SubmitPromptScenario::class)->executeWithOptions(
        room: $room->fresh(),
        engine: $engine,
        player: $guest,
        options: [
            1 => 'Co-op',
            2 => 'Versus',
            3 => 'Teams',
        ],
        prompt: 'Preferred format?',
    ))->toBeFalse();

    $advanced = app(SubmitPromptScenario::class)->executeWithOptions(
        room: $room->fresh(),
        engine: $engine,
        player: $guest,
        options: [
            'L' => 'Quick round',
            'M' => 'Normal round',
            'N' => 'Long round',
        ],
        prompt: 'Choose the pacing',
    );

    expect($advanced)->toBeTrue()
        ->and($room->fresh()->settings['phase'])->toBe('rounds')
        ->and($room->fresh()->currentRound()?->payload['options'])->toHaveCount(3);
});

it('advances prompt collection on server timeout when players are still missing prompts', function () {
    Event::fake([PromptCollectionStarted::class, PromptCollectionElapsed::class, RoundStarted::class]);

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
    app(StartGame::class)->execute($room, $engine, $host);

    $room->update([
        'settings' => [
            ...$room->fresh()->settings,
            'prompt_collection' => [
                ...$room->fresh()->settings['prompt_collection'],
                'ends_at' => now()->subSecond()->toIso8601String(),
            ],
        ],
    ]);

    $advanced = app(AdvancePromptCollection::class)->execute($room->fresh(), $engine);

    expect($advanced)->toBeTrue()
        ->and($room->fresh()->currentRound()?->round_number)->toBe(1);

    Event::assertDispatched(PromptCollectionElapsed::class);
    Event::assertDispatched(RoundStarted::class);
});

it('treats malformed prompt collection deadlines as elapsed to avoid stuck rooms', function () {
    Event::fake([PromptCollectionStarted::class, PromptCollectionElapsed::class, RoundStarted::class]);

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
    app(StartGame::class)->execute($room, $engine, $host);

    $room->update([
        'settings' => [
            ...$room->fresh()->settings,
            'prompt_collection' => [
                ...$room->fresh()->settings['prompt_collection'],
                'ends_at' => 'not-a-date',
            ],
        ],
    ]);

    $advanced = app(AdvancePromptCollection::class)->execute($room->fresh(), $engine);

    expect($advanced)->toBeTrue()
        ->and($room->fresh()->currentRound()?->round_number)->toBe(1);

    Event::assertDispatched(PromptCollectionElapsed::class);
    Event::assertDispatched(RoundStarted::class);
});

it('completes a round and finishes the game when engine says game over', function () {
    Event::fake([RoundStarted::class, RoundFinished::class, GameFinished::class]);

    $host = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);
    $room->state->transitionTo(Playing::class);

    $engine = new FakeGameEngine;
    $engine->gameShouldEnd = true;
    $engine->scores = [$host->id => 10];
    $engine->finalResults = [
        ['player_id' => $host->id, 'total_score' => 10, 'rank' => 1],
    ];

    $round = $engine->startRound($room, 1);

    app(CompleteRound::class)->execute($room, $engine, $round);

    expect($round->fresh()->finished_at)->not->toBeNull();
    expect($room->fresh()->settings['winner_player_id'])->toBe($host->id)
        ->and($room->fresh()->settings['final_results'][0]['player_id'])->toBe($host->id);

    Event::assertDispatched(GameFinished::class);
});

it('completes a round and starts the next round when game is not over', function () {
    Event::fake([RoundStarted::class, RoundFinished::class, GameFinished::class]);

    $host = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);
    $room->state->transitionTo(Playing::class);

    $engine = new FakeGameEngine;
    $engine->gameShouldEnd = false;
    $engine->scores = [];

    $round = $engine->startRound($room, 1);

    app(CompleteRound::class)->execute($room, $engine, $round);

    Event::assertDispatched(RoundFinished::class);
    Event::assertDispatched(RoundStarted::class, fn ($e) => $e->round->round_number === 2);
    Event::assertNotDispatched(GameFinished::class);
});

it('throws a helpful exception when completing a round after the room is finished', function () {
    $host = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);
    $room->state->transitionTo(Playing::class);

    $engine = new FakeGameEngine;
    $round = $engine->startRound($room, 1);

    $room->state->transitionTo(Finished::class);

    app(CompleteRound::class)->execute($room->fresh(), $engine, $round->fresh());
})->throws(RoundCannotBeCompletedException::class);

it('advances expired rounds server-side and emits timer elapsed event', function () {
    Event::fake([RoundTimerElapsed::class, RoundFinished::class, RoundStarted::class]);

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

    $engine = new FakeGameEngine;
    $engine->gameShouldEnd = false;
    $round = app(StartGame::class)->execute($room, $engine, $host);
    $round->update(['ends_at' => now()->subSecond()]);

    $advanced = app(AdvanceExpiredRound::class)->execute($room->fresh(), $engine);

    expect($advanced)->toBeTrue()
        ->and($round->fresh()->finished_at)->not->toBeNull();

    Event::assertDispatched(RoundTimerElapsed::class);
    Event::assertDispatched(RoundFinished::class);
    Event::assertDispatched(RoundStarted::class, fn ($event) => $event->round->round_number === 2);
});

it('does not advance rounds before the timer expires', function () {
    Event::fake([RoundTimerElapsed::class, RoundFinished::class, RoundStarted::class]);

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

    $engine = new FakeGameEngine;
    $round = app(StartGame::class)->execute($room, $engine, $host);
    $round->update(['ends_at' => now()->addSeconds(30)]);

    $advanced = app(AdvanceExpiredRound::class)->execute($room->fresh(), $engine);

    expect($advanced)->toBeFalse()
        ->and($round->fresh()->finished_at)->toBeNull();

    Event::assertNotDispatched(RoundTimerElapsed::class);
    Event::assertNotDispatched(RoundFinished::class);
});

it('advances rounds early once all turns are submitted', function () {
    Event::fake([RoundFinished::class, RoundStarted::class, GameFinished::class]);

    $host = Player::factory()->create();
    $guest = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);
    $room->state->transitionTo(Playing::class);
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
    $engine->submitTurn($round, $host->id, ['choice' => 'A']);
    $engine->submitTurn($round, $guest->id, ['choice' => 'B']);

    $advanced = app(AdvanceSubmittedRound::class)->execute($room->fresh(), $engine);

    expect($advanced)->toBeTrue()
        ->and($round->fresh()->finished_at)->not->toBeNull();

    Event::assertDispatched(RoundFinished::class);
    Event::assertDispatched(RoundStarted::class, fn ($event) => $event->round->round_number === 2);
    Event::assertNotDispatched(GameFinished::class);
});

it('does not advance rounds early while turns are still missing', function () {
    Event::fake([RoundFinished::class, RoundStarted::class]);

    $host = Player::factory()->create();
    $guest = Player::factory()->create();
    $room = Room::factory()->create(['host_player_id' => $host->id]);
    $room->state->transitionTo(Playing::class);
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
    $engine->submitTurn($round, $host->id, ['choice' => 'A']);

    $advanced = app(AdvanceSubmittedRound::class)->execute($room->fresh(), $engine);

    expect($advanced)->toBeFalse()
        ->and($round->fresh()->finished_at)->toBeNull();

    Event::assertNotDispatched(RoundFinished::class);
    Event::assertNotDispatched(RoundStarted::class);
});

<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use LloydieG\LaravelLobbyKit\Actions\AdvancePromptCollection;
use LloydieG\LaravelLobbyKit\Actions\JoinRoom;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Playing;
use LloydieG\LaravelLobbyKit\Support\ChannelNames;
use Workbench\App\Livewire\PlayRoomPanel;
use Workbench\App\Support\WorkbenchDemoGameEngine;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('broadcasting.default', 'log');
    Event::fake();
});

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
        ->assertSee('Game started. Submit 2 would-you-rather scenarios before the timer ends.')
        ->assertSee('Creation phase')
        ->assertSee('Think of situation #1');

    expect($room->fresh()->state)->toBeInstanceOf(Playing::class)
        ->and($room->fresh()->gameRounds()->count())->toBe(0)
        ->and($room->fresh()->settings['phase'])->toBe('prompt_collection');
});

it('lets players submit two creation prompts then auto-starts round one', function () {
    $host = Player::factory()->create(['display_name' => 'Host']);
    $guest = Player::factory()->create(['display_name' => 'Guest']);

    $room = Room::factory()->create(['code' => 'IDEA', 'host_player_id' => $host->id]);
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
        ->set('promptLeftOptionInput', 'Be able to fly')
        ->set('promptRightOptionInput', 'Breathe underwater')
        ->call('submitPromptScenario')
        ->assertSee('Scenario 1/2 submitted.')
        ->assertSee('Think of situation #2')
        ->assertSee('Would you rather Be able to fly or Breathe underwater?')
        ->set('promptLeftOptionInput', 'Have a robot chef')
        ->set('promptRightOptionInput', 'Have a robot chauffeur')
        ->call('submitPromptScenario')
        ->assertSee('Scenario 2/2 submitted.')
        ->assertSee('You submitted all your scenarios. Waiting for other players...');

    $room->update([
        'settings' => [
            ...$room->fresh()->settings,
            'prompt_collection' => [
                ...$room->fresh()->settings['prompt_collection'],
                'submissions' => [
                    (string) $host->id => [
                        [
                            'prompt' => 'Would you rather Be able to fly or Breathe underwater?',
                            'options' => ['A' => 'Be able to fly', 'B' => 'Breathe underwater'],
                            'author_player_id' => $host->id,
                        ],
                        [
                            'prompt' => 'Would you rather Have a robot chef or Have a robot chauffeur?',
                            'options' => ['A' => 'Have a robot chef', 'B' => 'Have a robot chauffeur'],
                            'author_player_id' => $host->id,
                        ],
                    ],
                    (string) $guest->id => [
                        [
                            'prompt' => 'Would you rather live in the mountains or by the ocean?',
                            'options' => ['A' => 'live in the mountains', 'B' => 'by the ocean'],
                            'author_player_id' => $guest->id,
                        ],
                        [
                            'prompt' => 'Would you rather teleport anywhere or read minds?',
                            'options' => ['A' => 'teleport anywhere', 'B' => 'read minds'],
                            'author_player_id' => $guest->id,
                        ],
                    ],
                ],
            ],
        ],
    ]);

    $panel->call('tickRoundTimer')
        ->assertSee('Prompt collection complete. Round 1 is live.')
        ->assertSee('Current Round #1');

    expect($room->fresh()->currentRound())->not->toBeNull();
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
        ->call('startGame');

    $room->fresh()->update([
        'settings' => [
            ...$room->fresh()->settings,
            'prompt_collection' => [
                ...$room->fresh()->settings['prompt_collection'],
                'submissions' => [
                    (string) $host->id => [
                        [
                            'prompt' => 'Would you rather Be invisible or Fly?',
                            'options' => ['A' => 'Be invisible', 'B' => 'Fly'],
                            'author_player_id' => $host->id,
                        ],
                        [
                            'prompt' => 'Would you rather Eat only pizza or only tacos?',
                            'options' => ['A' => 'Eat only pizza', 'B' => 'Only tacos'],
                            'author_player_id' => $host->id,
                        ],
                    ],
                    (string) $guest->id => [
                        [
                            'prompt' => 'Would you rather Teleport or read minds?',
                            'options' => ['A' => 'Teleport', 'B' => 'Read minds'],
                            'author_player_id' => $guest->id,
                        ],
                        [
                            'prompt' => 'Would you rather Be tiny or giant?',
                            'options' => ['A' => 'Be tiny', 'B' => 'Be giant'],
                            'author_player_id' => $guest->id,
                        ],
                    ],
                ],
            ],
        ],
    ]);

    app(AdvancePromptCollection::class)->execute($room->fresh(), new WorkbenchDemoGameEngine);

    Livewire::test(PlayRoomPanel::class, ['roomCode' => $room->code, 'currentPlayerId' => $host->id])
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

it('advances immediately after the final turn submission', function () {
    $host = Player::factory()->create(['display_name' => 'Host']);
    $guest = Player::factory()->create(['display_name' => 'Guest']);

    $room = Room::factory()->create(['code' => 'FAST', 'host_player_id' => $host->id]);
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
        ->call('startGame');

    $room->fresh()->update([
        'settings' => [
            ...$room->fresh()->settings,
            'prompt_collection' => [
                ...$room->fresh()->settings['prompt_collection'],
                'submissions' => [
                    (string) $host->id => [
                        [
                            'prompt' => 'Would you rather Have jet boots or Have a jetpack?',
                            'options' => ['A' => 'Have jet boots', 'B' => 'Have a jetpack'],
                            'author_player_id' => $host->id,
                        ],
                        [
                            'prompt' => 'Would you rather Read every book instantly or Speak every language?',
                            'options' => ['A' => 'Read every book instantly', 'B' => 'Speak every language'],
                            'author_player_id' => $host->id,
                        ],
                    ],
                    (string) $guest->id => [
                        [
                            'prompt' => 'Would you rather Live on a beach or Live in the mountains?',
                            'options' => ['A' => 'Live on a beach', 'B' => 'Live in the mountains'],
                            'author_player_id' => $guest->id,
                        ],
                        [
                            'prompt' => 'Would you rather Time travel forward or Time travel backward?',
                            'options' => ['A' => 'Time travel forward', 'B' => 'Time travel backward'],
                            'author_player_id' => $guest->id,
                        ],
                    ],
                ],
            ],
        ],
    ]);

    app(AdvancePromptCollection::class)->execute($room->fresh(), new WorkbenchDemoGameEngine);

    $round = $room->fresh()->currentRound();
    expect($round)->not->toBeNull();

    (new WorkbenchDemoGameEngine)->submitTurn($round, $guest->id, ['choice' => 'A']);

    Livewire::test(PlayRoomPanel::class, ['roomCode' => $room->code, 'currentPlayerId' => $host->id])
        ->set('choice', 'B')
        ->call('submitTurn')
        ->assertSee('All turns are in. Advancing now.')
        ->assertSee('Current Round #2');

    expect($room->fresh()->gameRounds()->count())->toBe(2)
        ->and($round->fresh()->finished_at)->not->toBeNull();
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
        ->toHaveKey("echo-presence:{$channelName},.lobby-kit.prompt-collection-started")
        ->toHaveKey("echo-presence:{$channelName},.lobby-kit.prompt-scenario-submitted")
        ->toHaveKey("echo-presence:{$channelName},.lobby-kit.prompt-collection-elapsed")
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
        ->assertSee('Game started. Submit 2 would-you-rather scenarios before the timer ends.');

    $room->fresh()->update([
        'settings' => [
            ...$room->fresh()->settings,
            'prompt_collection' => [
                ...$room->fresh()->settings['prompt_collection'],
                'ends_at' => now()->subSecond()->toIso8601String(),
            ],
        ],
    ]);

    $panel->call('tickRoundTimer')
        ->assertSee('Prompt collection complete. Round 1 is live.');

    expect($room->fresh()->currentRound()?->round_number)->toBe(1);
});

it('shows end-of-game winner based on split points', function () {
    $host = Player::factory()->create(['display_name' => 'Host']);
    $guest = Player::factory()->create(['display_name' => 'Guest']);

    $room = Room::factory()->create([
        'code' => 'WINR',
        'host_player_id' => $host->id,
        'settings' => [
            'final_results' => [
                ['player_id' => $guest->id, 'total_score' => 4, 'rank' => 1],
                ['player_id' => $host->id, 'total_score' => 2, 'rank' => 2],
            ],
            'winner_player_id' => $guest->id,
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

    Livewire::test(PlayRoomPanel::class, ['roomCode' => $room->code, 'currentPlayerId' => $host->id])
        ->assertSee('Game results')
        ->assertSee('Winner (best vote-splitter): Guest with 4 split points.');
});

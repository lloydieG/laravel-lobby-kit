<?php

namespace Workbench\App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use LloydieG\LaravelLobbyKit\Actions\AdvanceExpiredRound;
use LloydieG\LaravelLobbyKit\Actions\AdvancePromptCollection;
use LloydieG\LaravelLobbyKit\Actions\AdvanceSubmittedRound;
use LloydieG\LaravelLobbyKit\Actions\CompleteRound;
use LloydieG\LaravelLobbyKit\Actions\LeaveRoom;
use LloydieG\LaravelLobbyKit\Actions\StartGame;
use LloydieG\LaravelLobbyKit\Actions\SubmitPromptScenario;
use LloydieG\LaravelLobbyKit\Events\TurnSubmitted;
use LloydieG\LaravelLobbyKit\Exceptions\LobbyKitException;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\Support\ChannelNames;
use Workbench\App\Support\WorkbenchDemoGameEngine;

class PlayRoomPanel extends Component
{
    public string $roomCode;

    public int $currentPlayerId;

    public string $choice = '';

    public string $promptLeftOptionInput = '';

    public string $promptRightOptionInput = '';

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function mount(string $roomCode, int $currentPlayerId): void
    {
        $this->roomCode = strtoupper($roomCode);
        $this->currentPlayerId = $currentPlayerId;
    }

    /**
     * @return array<string, string>
     */
    protected function getListeners(): array
    {
        $channelName = ChannelNames::roomPresence($this->roomCode);

        return [
            "echo-presence:{$channelName},here" => 'handlePresenceHere',
            "echo-presence:{$channelName},joining" => 'handlePresenceJoining',
            "echo-presence:{$channelName},leaving" => 'handlePresenceLeaving',
            "echo-presence:{$channelName},.lobby-kit.player-joined" => 'handlePlayerJoinedEvent',
            "echo-presence:{$channelName},.lobby-kit.player-left" => 'handlePlayerLeftEvent',
            "echo-presence:{$channelName},.lobby-kit.player-kicked" => 'handlePlayerKickedEvent',
            "echo-presence:{$channelName},.lobby-kit.turn-submitted" => 'handleTurnSubmittedEvent',
            "echo-presence:{$channelName},.lobby-kit.round-started" => 'handleRoundStartedEvent',
            "echo-presence:{$channelName},.lobby-kit.round-finished" => 'handleRoundFinishedEvent',
            "echo-presence:{$channelName},.lobby-kit.round-timer-elapsed" => 'handleRoundTimerElapsedEvent',
            "echo-presence:{$channelName},.lobby-kit.game-finished" => 'handleGameFinishedEvent',
            "echo-presence:{$channelName},.lobby-kit.prompt-collection-started" => 'handlePromptCollectionStartedEvent',
            "echo-presence:{$channelName},.lobby-kit.prompt-scenario-submitted" => 'handlePromptScenarioSubmittedEvent',
            "echo-presence:{$channelName},.lobby-kit.prompt-collection-elapsed" => 'handlePromptCollectionElapsedEvent',
        ];
    }

    public function tickRoundTimer(): void
    {
        $room = $this->loadRoom();

        $promptCollectionAdvanced = app(AdvancePromptCollection::class)->execute($room, new WorkbenchDemoGameEngine);

        if ($promptCollectionAdvanced) {
            $this->statusMessage = 'Prompt collection complete. Round 1 is live.';
            $this->errorMessage = null;

            return;
        }

        $advanced = app(AdvanceExpiredRound::class)->execute($room, new WorkbenchDemoGameEngine);

        if ($advanced) {
            $this->statusMessage = 'Round timer elapsed. Advancing now.';
            $this->errorMessage = null;
        }
    }

    public function refreshPanel(): void
    {
        $this->errorMessage = null;

        $playerCount = $this->loadRoom()->players->count();
        $this->statusMessage = "Live update received. {$playerCount} players in lobby.";
    }

    /**
     * @param  array<int, array<string, mixed>>  $members
     */
    public function handlePresenceHere(array $members = []): void
    {
        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $member
     */
    public function handlePresenceJoining(array $member = []): void
    {
        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $member
     */
    public function handlePresenceLeaving(array $member = []): void
    {
        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handlePlayerJoinedEvent(array $event = []): void
    {
        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handlePlayerLeftEvent(array $event = []): void
    {
        if ((int) ($event['player_id'] ?? 0) === $this->currentPlayerId) {
            $this->redirect('/play', navigate: true);

            return;
        }

        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handlePlayerKickedEvent(array $event = []): void
    {
        if ((int) ($event['player_id'] ?? 0) === $this->currentPlayerId) {
            $this->redirect('/play', navigate: true);

            return;
        }

        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handleTurnSubmittedEvent(array $event = []): void
    {
        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handleRoundStartedEvent(array $event = []): void
    {
        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handleRoundFinishedEvent(array $event = []): void
    {
        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handleRoundTimerElapsedEvent(array $event = []): void
    {
        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handleGameFinishedEvent(array $event = []): void
    {
        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handlePromptCollectionStartedEvent(array $event = []): void
    {
        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handlePromptScenarioSubmittedEvent(array $event = []): void
    {
        $this->refreshPanel();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handlePromptCollectionElapsedEvent(array $event = []): void
    {
        $this->refreshPanel();
    }

    public function startGame(): void
    {
        $this->errorMessage = null;
        $this->statusMessage = null;

        $room = $this->loadRoom();
        $currentPlayer = $this->loadCurrentPlayer();

        try {
            $round = app(StartGame::class)->execute($room, new WorkbenchDemoGameEngine, $currentPlayer);

            if ($round === null) {
                $this->statusMessage = 'Game started. Submit 2 would-you-rather scenarios before the timer ends.';
            } else {
                $this->statusMessage = 'Game started. Round 1 is live.';
            }
        } catch (LobbyKitException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function submitPromptScenario(): void
    {
        $this->errorMessage = null;
        $this->statusMessage = null;

        $room = $this->loadRoom();
        $currentPlayer = $this->loadCurrentPlayer();

        try {
            $advanced = app(SubmitPromptScenario::class)->execute(
                $room,
                new WorkbenchDemoGameEngine,
                $currentPlayer,
                $this->promptLeftOptionInput,
                $this->promptRightOptionInput,
            );
        } catch (LobbyKitException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->promptLeftOptionInput = '';
        $this->promptRightOptionInput = '';

        if ($advanced) {
            $this->statusMessage = 'All scenarios are in. Round 1 is live.';

            return;
        }

        $freshRoom = $this->loadRoom();
        $submitted = $this->currentPlayerPromptSubmissionCount($freshRoom);
        $required = $this->requiredPromptSubmissions($freshRoom);

        $this->statusMessage = "Scenario {$submitted}/{$required} submitted.";
    }

    public function submitTurn(): void
    {
        $this->errorMessage = null;
        $this->statusMessage = null;

        $room = $this->loadRoom();

        if ($this->isPromptCollectionActive($room)) {
            $this->errorMessage = 'You can submit answers after the prompt collection phase ends.';

            return;
        }

        $round = $room->currentRound();

        if (! $round) {
            $this->errorMessage = 'There is no active round to submit yet.';

            return;
        }

        $options = $this->resolveOptionLabels($round);
        $this->synchronizeChoice($options);

        (new WorkbenchDemoGameEngine)->submitTurn($round, $this->currentPlayerId, [
            'choice' => $this->choice,
        ]);

        event(new TurnSubmitted($room, $round, $this->currentPlayerId, [
            'choice' => $this->choice,
        ]));

        $advanced = app(AdvanceSubmittedRound::class)->execute($room->fresh(), new WorkbenchDemoGameEngine);

        if ($advanced) {
            $this->statusMessage = 'All turns are in. Advancing now.';

            return;
        }

        $this->statusMessage = 'Turn submitted for the current round.';
    }

    public function completeRound(): void
    {
        $this->errorMessage = null;
        $this->statusMessage = null;

        $room = $this->loadRoom();
        $round = $room->currentRound();

        if (! $round) {
            $this->errorMessage = 'No round is active. Start the game first.';

            return;
        }

        try {
            app(CompleteRound::class)->execute($room, new WorkbenchDemoGameEngine, $round);
            $this->statusMessage = 'Round completed.';
        } catch (LobbyKitException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function leaveRoom(): void
    {
        $this->errorMessage = null;
        $this->statusMessage = null;

        $room = $this->loadRoom();
        $currentPlayer = $this->loadCurrentPlayer();

        try {
            app(LeaveRoom::class)->execute($room, $currentPlayer);
        } catch (LobbyKitException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->redirect('/play', navigate: true);
    }

    /** @return View */
    public function render()
    {
        $room = $this->loadRoom();
        $currentPlayer = $this->loadCurrentPlayer();
        $currentRound = $room->currentRound();
        $isPromptCollectionActive = $this->isPromptCollectionActive($room);
        $promptCollection = $this->promptCollectionState($room);
        $requiredPromptSubmissions = max(1, (int) ($promptCollection['required_per_player'] ?? 2));
        $currentPlayerPromptSubmissions = $this->currentPlayerPrompts($room);
        $submittedPlayers = $this->submittedPlayersCount($room, $requiredPromptSubmissions);
        $totalPlayers = $room->players->count();
        $optionLabels = $this->resolveOptionLabels($currentRound);
        $choiceSummary = $this->buildChoiceSummary($currentRound, array_keys($optionLabels));
        $this->synchronizeChoice($optionLabels);

        return view('livewire.play-room-panel', [
            'room' => $room,
            'currentPlayer' => $currentPlayer,
            'currentRound' => $currentRound,
            'isPromptCollectionActive' => $isPromptCollectionActive,
            'promptCollectionEndsAtIso' => $this->promptCollectionEndsAtIso($room),
            'promptCollectionDurationSeconds' => (int) ($room->settings['prompt_collection_seconds'] ?? 0),
            'requiredPromptSubmissions' => $requiredPromptSubmissions,
            'currentPlayerPromptSubmissions' => $currentPlayerPromptSubmissions,
            'currentPlayerSubmittedPromptCount' => count($currentPlayerPromptSubmissions),
            'submittedPlayersCount' => $submittedPlayers,
            'totalPlayersCount' => $totalPlayers,
            'roundEndsAtIso' => $currentRound?->ends_at?->toIso8601String(),
            'roundTimerSeconds' => (int) ($room->settings['round_timer_seconds'] ?? 0),
            'isHost' => $room->host_player_id === $this->currentPlayerId,
            'currentPlayerTurn' => $currentRound?->turns->firstWhere('player_id', $this->currentPlayerId),
            'optionLabels' => $optionLabels,
            'choiceSummaryText' => $this->formatChoiceSummary($choiceSummary),
            'finalResults' => $this->finalResults($room),
            'winner' => $this->winner($room),
        ]);
    }

    private function loadRoom(): Room
    {
        return Room::query()
            ->where('code', $this->roomCode)
            ->with([
                'players' => fn ($query) => $query->orderBy('display_name'),
                'gameRounds.turns',
            ])
            ->firstOrFail();
    }

    /** @return array<string, string> */
    private function resolveOptionLabels(?GameRound $round): array
    {
        $options = (array) ($round?->payload['options'] ?? []);
        $normalized = [];

        foreach ($options as $key => $label) {
            $normalized[(string) $key] = (string) $label;
        }

        if ($normalized !== []) {
            return $normalized;
        }

        return [
            'A' => 'Option A',
            'B' => 'Option B',
        ];
    }

    /**
     * @param  array<int, string>  $allowedChoices
     * @return array<string, int>
     */
    private function buildChoiceSummary(?GameRound $round, array $allowedChoices): array
    {
        $summary = [];

        foreach ($allowedChoices as $choice) {
            $summary[$choice] = 0;
        }

        if ($round === null) {
            return $summary;
        }

        $counts = $round->turns
            ->filter(fn ($turn): bool => $turn->submitted_at !== null)
            ->map(fn ($turn): string => (string) data_get($turn->payload, 'choice', ''))
            ->filter(fn (string $choice): bool => in_array($choice, $allowedChoices, true))
            ->countBy();

        foreach ($allowedChoices as $choice) {
            $summary[$choice] = (int) ($counts[$choice] ?? 0);
        }

        return $summary;
    }

    private function loadCurrentPlayer(): Player
    {
        return Player::query()->findOrFail($this->currentPlayerId);
    }

    /**
     * @param  array<string, string>  $optionLabels
     */
    private function synchronizeChoice(array $optionLabels): void
    {
        if (array_key_exists($this->choice, $optionLabels)) {
            return;
        }

        $firstOption = array_key_first($optionLabels);

        if ($firstOption !== null) {
            $this->choice = (string) $firstOption;
        }
    }

    /**
     * @param  array<string, int>  $choiceSummary
     */
    private function formatChoiceSummary(array $choiceSummary): string
    {
        return collect($choiceSummary)
            ->map(fn (int $count, string $choice): string => "{$choice} ({$count})")
            ->implode(' / ');
    }

    private function isPromptCollectionActive(Room $room): bool
    {
        return ($room->settings['phase'] ?? null) === 'prompt_collection';
    }

    /** @return array<string, mixed> */
    private function promptCollectionState(Room $room): array
    {
        $promptCollection = $room->settings['prompt_collection'] ?? [];

        return is_array($promptCollection) ? $promptCollection : [];
    }

    private function promptCollectionEndsAtIso(Room $room): ?string
    {
        $endsAt = $this->promptCollectionState($room)['ends_at'] ?? null;

        if (! is_string($endsAt) || trim($endsAt) === '') {
            return null;
        }

        return $endsAt;
    }

    private function requiredPromptSubmissions(Room $room): int
    {
        return max(1, (int) ($this->promptCollectionState($room)['required_per_player'] ?? 2));
    }

    /** @return array<int, string> */
    private function currentPlayerPrompts(Room $room): array
    {
        $submissions = $this->promptCollectionState($room)['submissions'] ?? [];

        if (! is_array($submissions)) {
            return [];
        }

        $playerPrompts = $submissions[(string) $this->currentPlayerId] ?? [];

        if (! is_array($playerPrompts)) {
            return [];
        }

        return collect($playerPrompts)
            ->map(function (mixed $prompt): ?string {
                if (! is_array($prompt)) {
                    return null;
                }

                $promptText = trim((string) ($prompt['prompt'] ?? ''));

                return $promptText !== '' ? $promptText : null;
            })
            ->filter(fn (?string $prompt): bool => $prompt !== null)
            ->values()
            ->all();
    }

    private function currentPlayerPromptSubmissionCount(Room $room): int
    {
        return count($this->currentPlayerPrompts($room));
    }

    private function submittedPlayersCount(Room $room, int $requiredPromptSubmissions): int
    {
        $submissions = $this->promptCollectionState($room)['submissions'] ?? [];

        if (! is_array($submissions)) {
            return 0;
        }

        return collect($submissions)
            ->filter(fn (mixed $prompts): bool => is_array($prompts) && count($prompts) >= $requiredPromptSubmissions)
            ->count();
    }

    /**
     * @return array<int, array{player_id: int, total_score: int, rank: int, player_name: string}>
     */
    private function finalResults(Room $room): array
    {
        $results = $room->settings['final_results'] ?? [];

        if (! is_array($results)) {
            return [];
        }

        return collect($results)
            ->map(function (mixed $result) use ($room): ?array {
                if (! is_array($result)) {
                    return null;
                }

                $playerId = (int) ($result['player_id'] ?? 0);

                if ($playerId <= 0) {
                    return null;
                }

                $playerName = (string) ($room->players->firstWhere('id', $playerId)?->display_name ?? "Player #{$playerId}");

                return [
                    'player_id' => $playerId,
                    'total_score' => (int) ($result['total_score'] ?? 0),
                    'rank' => (int) ($result['rank'] ?? 0),
                    'player_name' => $playerName,
                ];
            })
            ->filter(fn (?array $result): bool => $result !== null)
            ->values()
            ->all();
    }

    /** @return array{player_id: int, total_score: int, rank: int, player_name: string}|null */
    private function winner(Room $room): ?array
    {
        $results = $this->finalResults($room);

        return $results[0] ?? null;
    }
}

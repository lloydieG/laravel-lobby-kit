<?php

namespace Workbench\App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use LloydieG\LaravelLobbyKit\Actions\AdvanceExpiredRound;
use LloydieG\LaravelLobbyKit\Actions\CompleteRound;
use LloydieG\LaravelLobbyKit\Actions\LeaveRoom;
use LloydieG\LaravelLobbyKit\Actions\StartGame;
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
        ];
    }

    public function tickRoundTimer(): void
    {
        $room = $this->loadRoom();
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

    public function startGame(): void
    {
        $this->errorMessage = null;
        $this->statusMessage = null;

        $room = $this->loadRoom();
        $currentPlayer = $this->loadCurrentPlayer();

        try {
            app(StartGame::class)->execute($room, new WorkbenchDemoGameEngine, $currentPlayer);
            $this->statusMessage = 'Game started. Round 1 is live.';
        } catch (LobbyKitException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function submitTurn(): void
    {
        $this->errorMessage = null;
        $this->statusMessage = null;

        $room = $this->loadRoom();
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
        $optionLabels = $this->resolveOptionLabels($currentRound);
        $choiceSummary = $this->buildChoiceSummary($currentRound, array_keys($optionLabels));
        $this->synchronizeChoice($optionLabels);

        return view('livewire.play-room-panel', [
            'room' => $room,
            'currentPlayer' => $currentPlayer,
            'currentRound' => $currentRound,
            'roundEndsAtIso' => $currentRound?->ends_at?->toIso8601String(),
            'roundTimerSeconds' => (int) ($room->settings['round_timer_seconds'] ?? 0),
            'isHost' => $room->host_player_id === $this->currentPlayerId,
            'currentPlayerTurn' => $currentRound?->turns->firstWhere('player_id', $this->currentPlayerId),
            'optionLabels' => $optionLabels,
            'choiceSummaryText' => $this->formatChoiceSummary($choiceSummary),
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
}

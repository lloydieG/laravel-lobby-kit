<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use Illuminate\Support\Facades\DB;
use LloydieG\LaravelLobbyKit\Contracts\GameEngine;
use LloydieG\LaravelLobbyKit\Events\PromptScenarioSubmitted;
use LloydieG\LaravelLobbyKit\Exceptions\LobbyKitException;
use LloydieG\LaravelLobbyKit\Exceptions\PlayerNotInRoomException;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Playing;

class SubmitPromptScenario
{
    public function __construct(
        private AdvancePromptCollection $advancePromptCollection,
    ) {}

    /**
     * Submit one creation-phase prompt and advance into round 1 if everyone is done.
     */
    public function execute(Room $room, GameEngine $engine, Player $player, string $leftOption, string $rightOption): bool
    {
        return $this->executeWithOptions(
            room: $room,
            engine: $engine,
            player: $player,
            options: [
                'A' => $leftOption,
                'B' => $rightOption,
            ],
            prompt: null,
            validationMessage: 'Please enter both sides of your would-you-rather scenario.',
        );
    }

    /**
     * Submit one creation-phase scenario with game-agnostic option keys.
     *
     * @param  array<string|int, string>  $options
     */
    public function executeWithOptions(
        Room $room,
        GameEngine $engine,
        Player $player,
        array $options,
        ?string $prompt = null,
        string $validationMessage = 'Please enter at least two unique options for this scenario.',
    ): bool {
        $normalizedOptions = $this->normalizeOptions($options, $validationMessage);

        DB::transaction(function () use ($room, $player, $normalizedOptions, $prompt): void {
            $lockedRoom = $this->loadLockedPromptCollectionRoom($room, $player);
            $settings = $this->validatedPromptCollectionSettings($lockedRoom);
            $promptCollection = $this->promptCollectionState($settings);

            $requiredPerPlayer = max(1, (int) ($promptCollection['required_per_player'] ?? 2));
            /** @var array<string, array<int, array<string, mixed>>> $submissions */
            $submissions = $this->normalizeSubmissions($promptCollection['submissions'] ?? []);
            $playerPrompts = $this->appendPlayerPrompt(
                submissions: $submissions,
                player: $player,
                requiredPerPlayer: $requiredPerPlayer,
                options: $normalizedOptions,
                prompt: $prompt,
            );

            $promptCollection['submissions'] = $submissions;
            $settings['prompt_collection'] = $promptCollection;
            $lockedRoom->update(['settings' => $settings]);

            [$completedPlayers, $totalPlayers] = $this->submissionProgress($lockedRoom, $submissions, $requiredPerPlayer);

            event(new PromptScenarioSubmitted(
                $lockedRoom,
                $player->id,
                count($playerPrompts),
                $requiredPerPlayer,
                $completedPlayers,
                $totalPlayers,
            ));
        }, 3);

        return $this->advancePromptCollection->execute($room->fresh(), $engine);
    }

    /**
     * @param  array<string|int, string>  $options
     * @return array<string, string>
     */
    private function normalizeOptions(array $options, string $validationMessage): array
    {
        $normalized = [];
        $seenValues = [];

        foreach ($options as $key => $value) {
            $label = trim((string) $value);

            if ($label === '') {
                continue;
            }

            $valueFingerprint = strtolower($label);

            if (isset($seenValues[$valueFingerprint])) {
                continue;
            }

            $optionKey = trim((string) $key);
            $normalizedKey = $optionKey !== '' ? $optionKey : (string) (count($normalized) + 1);

            $normalized[$normalizedKey] = $label;
            $seenValues[$valueFingerprint] = true;
        }

        if (count($normalized) < 2) {
            throw new LobbyKitException($validationMessage);
        }

        return $normalized;
    }

    private function buildPromptText(array $options, ?string $prompt): string
    {
        $explicitPrompt = trim((string) $prompt);

        if ($explicitPrompt !== '') {
            return $explicitPrompt;
        }

        $labels = array_values($options);

        if (count($labels) === 2) {
            return sprintf('Would you rather %s or %s?', $labels[0], $labels[1]);
        }

        return 'Choose one option: '.implode(' | ', $labels);
    }

    private function loadLockedPromptCollectionRoom(Room $room, Player $player): Room
    {
        /** @var Room|null $lockedRoom */
        $lockedRoom = Room::query()->whereKey($room->id)->lockForUpdate()->first();

        if (! $lockedRoom || ! $lockedRoom->state instanceof Playing) {
            throw new LobbyKitException('Prompt collection is only available while the room is playing.');
        }

        if (! $lockedRoom->players()->where('player_id', $player->id)->exists()) {
            throw PlayerNotInRoomException::forPlayerAndRoom($player, $lockedRoom);
        }

        return $lockedRoom;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPromptCollectionSettings(Room $room): array
    {
        $settings = is_array($room->settings) ? $room->settings : [];

        if (($settings['phase'] ?? null) !== 'prompt_collection') {
            throw new LobbyKitException('Prompt collection is not active for this room.');
        }

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function promptCollectionState(array $settings): array
    {
        $promptCollection = $settings['prompt_collection'] ?? [];

        return is_array($promptCollection) ? $promptCollection : [];
    }

    /**
     * @param  array<int|string, array<int, array<string, mixed>>>  $submissions
     * @param  array<string, string>  $options
     * @return array<int, array<string, mixed>>
     */
    private function appendPlayerPrompt(
        array &$submissions,
        Player $player,
        int $requiredPerPlayer,
        array $options,
        ?string $prompt,
    ): array {
        $playerKey = (string) $player->id;
        $playerPrompts = $submissions[$playerKey] ?? [];

        if (count($playerPrompts) >= $requiredPerPlayer) {
            throw new LobbyKitException('You already submitted all required scenarios for this game.');
        }

        $playerPrompts[] = [
            'prompt' => $this->buildPromptText($options, $prompt),
            'options' => $options,
            'author_player_id' => $player->id,
        ];

        $submissions[$playerKey] = $playerPrompts;

        return $playerPrompts;
    }

    /**
     * @param  array<int|string, array<int, array<string, mixed>>>  $submissions
     * @return array{int, int}
     */
    private function submissionProgress(Room $room, array $submissions, int $requiredPerPlayer): array
    {
        $playerTable = $room->players()->getRelated()->getTable();
        $playerIds = $room->players()
            ->pluck("{$playerTable}.id")
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $totalPlayers = count($playerIds);
        $completedPlayers = collect($playerIds)
            ->filter(fn (int $playerId): bool => count($submissions[(string) $playerId] ?? []) >= $requiredPerPlayer)
            ->count();

        return [$completedPlayers, $totalPlayers];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function normalizeSubmissions(mixed $submissions): array
    {
        if (! is_array($submissions)) {
            return [];
        }

        $normalized = [];

        foreach ($submissions as $playerId => $playerPrompts) {
            if (! is_array($playerPrompts)) {
                continue;
            }

            $normalized[(string) $playerId] = collect($playerPrompts)
                ->map(function (mixed $prompt): ?array {
                    if (! is_array($prompt)) {
                        return null;
                    }

                    return [
                        'prompt' => (string) ($prompt['prompt'] ?? ''),
                        'options' => is_array($prompt['options'] ?? null) ? $prompt['options'] : [],
                        'author_player_id' => (int) ($prompt['author_player_id'] ?? 0),
                    ];
                })
                ->filter(fn (?array $prompt): bool => $prompt !== null)
                ->values()
                ->all();
        }

        return $normalized;
    }
}

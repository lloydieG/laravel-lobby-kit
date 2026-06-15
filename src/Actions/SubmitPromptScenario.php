<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use Illuminate\Support\Collection;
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

            $requiredPerPlayer = max(1, (int) $promptCollection->get('required_per_player', 2));
            /** @var array<string, array<int, array<string, mixed>>> $submissions */
            $submissions = $this->normalizeSubmissions($promptCollection->get('submissions', []));
            [$submissions, $playerPrompts] = $this->appendPlayerPrompt(
                submissions: $submissions,
                player: $player,
                requiredPerPlayer: $requiredPerPlayer,
                options: $normalizedOptions,
                prompt: $prompt,
            );

            $lockedRoom->update([
                'settings' => $settings
                    ->put('prompt_collection', $promptCollection->put('submissions', $submissions)->all())
                    ->all(),
            ]);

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
        /** @var array<string, string> $normalized */
        $normalized = collect($options)
            ->map(fn (mixed $value, mixed $key): array => [
                'key' => trim((string) $key),
                'label' => trim((string) $value),
            ])
            ->filter(fn (array $option): bool => $option['label'] !== '')
            ->unique(fn (array $option): string => strtolower($option['label']))
            ->values()
            ->mapWithKeys(fn (array $option, int $index): array => [
                ($option['key'] !== '' ? $option['key'] : (string) ($index + 1)) => $option['label'],
            ])
            ->all();

        if (count($normalized) < 2) {
            throw new LobbyKitException($validationMessage);
        }

        return $normalized;
    }

    /**
     * @param  array<string, string>  $options
     */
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

    /** @return Collection<string, mixed> */
    private function validatedPromptCollectionSettings(Room $room): Collection
    {
        $settings = collect(is_array($room->settings) ? $room->settings : []);

        if ($settings->get('phase') !== 'prompt_collection') {
            throw new LobbyKitException('Prompt collection is not active for this room.');
        }

        return $settings;
    }

    /**
     * @param  Collection<string, mixed>  $settings
     * @return Collection<string, mixed>
     */
    private function promptCollectionState(Collection $settings): Collection
    {
        $promptCollection = $settings->get('prompt_collection', []);

        return collect(is_array($promptCollection) ? $promptCollection : []);
    }

    /**
     * @param  array<int|string, array<int, array<string, mixed>>>  $submissions
     * @param  array<string, string>  $options
     * @return array{array<int|string, array<int, array<string, mixed>>>, array<int, array<string, mixed>>}
     */
    private function appendPlayerPrompt(
        array $submissions,
        Player $player,
        int $requiredPerPlayer,
        array $options,
        ?string $prompt,
    ): array {
        $playerKey = (string) $player->id;
        $playerPrompts = collect($submissions[$playerKey] ?? []);

        if ($playerPrompts->count() >= $requiredPerPlayer) {
            throw new LobbyKitException('You already submitted all required scenarios for this game.');
        }

        $updatedPlayerPrompts = $playerPrompts->push([
            'prompt' => $this->buildPromptText($options, $prompt),
            'options' => $options,
            'author_player_id' => $player->id,
        ])->values()->all();

        $submissions[$playerKey] = $updatedPlayerPrompts;

        return [$submissions, $updatedPlayerPrompts];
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
            ->map(static fn ($id): int => (int) $id);

        $totalPlayers = $playerIds->count();
        $completedPlayers = $playerIds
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

        /** @var array<string, array<int, array<string, mixed>>> $normalized */
        $normalized = collect($submissions)
            ->filter(fn (mixed $playerPrompts): bool => is_array($playerPrompts))
            ->mapWithKeys(fn (mixed $playerPrompts, mixed $playerId): array => [
                (string) $playerId => collect($playerPrompts)
                    ->map(fn (mixed $prompt): ?array => $this->normalizePromptPayload($prompt))
                    ->filter(fn (?array $prompt): bool => $prompt !== null)
                    ->values()
                    ->all(),
            ])
            ->all();

        return $normalized;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function normalizePromptPayload(mixed $prompt): ?array
    {
        if (! is_array($prompt)) {
            return null;
        }

        return [
            'prompt' => (string) ($prompt['prompt'] ?? ''),
            'options' => collect(is_array($prompt['options'] ?? null) ? $prompt['options'] : [])
                ->mapWithKeys(fn (mixed $value, mixed $key): array => [trim((string) $key) => trim((string) $value)])
                ->filter(fn (string $value, string $key): bool => $key !== '' && $value !== '')
                ->all(),
            'author_player_id' => (int) ($prompt['author_player_id'] ?? 0),
        ];
    }
}

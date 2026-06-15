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
        $trimmedLeftOption = trim($leftOption);
        $trimmedRightOption = trim($rightOption);

        if ($trimmedLeftOption === '' || $trimmedRightOption === '') {
            throw new LobbyKitException('Please enter both sides of your would-you-rather scenario.');
        }

        if (strcasecmp($trimmedLeftOption, $trimmedRightOption) === 0) {
            throw new LobbyKitException('Please submit two different options so players can choose between them.');
        }

        DB::transaction(function () use ($room, $player, $trimmedLeftOption, $trimmedRightOption): void {
            /** @var Room|null $lockedRoom */
            $lockedRoom = Room::query()->whereKey($room->id)->lockForUpdate()->first();

            if (! $lockedRoom || ! $lockedRoom->state instanceof Playing) {
                throw new LobbyKitException('Prompt collection is only available while the room is playing.');
            }

            if (! $lockedRoom->players()->where('player_id', $player->id)->exists()) {
                throw PlayerNotInRoomException::forPlayerAndRoom($player, $lockedRoom);
            }

            $settings = is_array($lockedRoom->settings) ? $lockedRoom->settings : [];

            if (($settings['phase'] ?? null) !== 'prompt_collection') {
                throw new LobbyKitException('Prompt collection is not active for this room.');
            }

            $promptCollection = is_array($settings['prompt_collection'] ?? null)
                ? $settings['prompt_collection']
                : [];

            $requiredPerPlayer = max(1, (int) ($promptCollection['required_per_player'] ?? 2));
            $submissions = $this->normalizeSubmissions($promptCollection['submissions'] ?? []);
            $playerKey = (string) $player->id;
            $playerPrompts = $submissions[$playerKey] ?? [];

            if (count($playerPrompts) >= $requiredPerPlayer) {
                throw new LobbyKitException('You already submitted all required scenarios for this game.');
            }

            $playerPrompts[] = [
                'prompt' => "Would you rather {$trimmedLeftOption} or {$trimmedRightOption}?",
                'options' => [
                    'A' => $trimmedLeftOption,
                    'B' => $trimmedRightOption,
                ],
                'author_player_id' => $player->id,
            ];
            $submissions[$playerKey] = $playerPrompts;
            $promptCollection['submissions'] = $submissions;
            $settings['prompt_collection'] = $promptCollection;
            $lockedRoom->update(['settings' => $settings]);

            $playerTable = $lockedRoom->players()->getRelated()->getTable();
            $playerIds = $lockedRoom->players()
                ->pluck("{$playerTable}.id")
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $totalPlayers = count($playerIds);
            $completedPlayers = collect($playerIds)
                ->filter(fn (int $playerId): bool => count($submissions[(string) $playerId] ?? []) >= $requiredPerPlayer)
                ->count();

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

<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LloydieG\LaravelLobbyKit\Contracts\GameEngine;
use LloydieG\LaravelLobbyKit\Events\PromptCollectionElapsed;
use LloydieG\LaravelLobbyKit\Events\RoundStarted;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Playing;

class AdvancePromptCollection
{
    public function execute(Room $room, GameEngine $engine): bool
    {
        return DB::transaction(function () use ($room, $engine): bool {
            /** @var Room|null $lockedRoom */
            $lockedRoom = Room::query()->whereKey($room->id)->lockForUpdate()->first();

            if (! $lockedRoom || ! $lockedRoom->state instanceof Playing) {
                return false;
            }

            if ($lockedRoom->gameRounds()->exists()) {
                return false;
            }

            $settings = is_array($lockedRoom->settings) ? $lockedRoom->settings : [];

            if (($settings['phase'] ?? null) !== 'prompt_collection') {
                return false;
            }

            $promptCollection = is_array($settings['prompt_collection'] ?? null)
                ? $settings['prompt_collection']
                : [];

            $requiredPerPlayer = max(1, (int) ($promptCollection['required_per_player'] ?? 2));
            $submissions = $this->normalizeSubmissions($promptCollection['submissions'] ?? []);

            $playerTable = $lockedRoom->players()->getRelated()->getTable();

            $playerIds = $lockedRoom->players()
                ->orderBy(config('lobby-kit.table_prefix', 'lobby_kit_').'room_players.turn_order')
                ->pluck("{$playerTable}.id")
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $totalPlayers = count($playerIds);

            if ($totalPlayers === 0) {
                return false;
            }

            $completedPlayers = collect($playerIds)
                ->filter(fn (int $playerId): bool => count($submissions[(string) $playerId] ?? []) >= $requiredPerPlayer)
                ->count();

            $expired = $this->isPromptCollectionExpired($promptCollection['ends_at'] ?? null);

            if (! $expired && $completedPlayers < $totalPlayers) {
                return false;
            }

            $customPrompts = [];

            foreach ($playerIds as $playerId) {
                $playerPrompts = array_slice($submissions[(string) $playerId] ?? [], 0, $requiredPerPlayer);

                foreach ($playerPrompts as $prompt) {
                    $normalizedPrompt = $this->normalizePromptEntry($prompt, $playerId);

                    if ($normalizedPrompt !== null) {
                        $customPrompts[] = $normalizedPrompt;
                    }
                }
            }

            $settings['phase'] = 'rounds';
            unset($settings['prompt_collection']);

            if ($customPrompts !== []) {
                $settings['custom_prompts'] = $customPrompts;
                $settings['maxRounds'] = count($customPrompts);
            }

            $lockedRoom->update(['settings' => $settings]);

            if ($expired) {
                event(new PromptCollectionElapsed($lockedRoom));
            }

            $round = $engine->startRound($lockedRoom, 1);
            event(new RoundStarted($lockedRoom, $round));

            return true;
        }, 3);
    }

    private function isPromptCollectionExpired(mixed $endsAt): bool
    {
        if (! is_string($endsAt) || trim($endsAt) === '') {
            return false;
        }

        try {
            return now()->greaterThanOrEqualTo(Carbon::parse($endsAt));
        } catch (\Throwable) {
            return true;
        }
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

    /**
     * @param  array<string, mixed>  $prompt
     * @return array<string, mixed>|null
     */
    private function normalizePromptEntry(array $prompt, int $defaultAuthorPlayerId): ?array
    {
        $promptText = trim((string) ($prompt['prompt'] ?? ''));
        $rawOptions = is_array($prompt['options'] ?? null) ? $prompt['options'] : [];

        $options = [];

        foreach ($rawOptions as $key => $value) {
            $optionKey = trim((string) $key);
            $label = trim((string) $value);

            if ($optionKey === '' || $label === '') {
                continue;
            }

            $options[$optionKey] = $label;
        }

        if (count($options) < 2) {
            return null;
        }

        if ($promptText === '') {
            $promptText = 'Choose one option: '.implode(' | ', array_values($options));
        }

        return [
            'prompt' => $promptText,
            'options' => $options,
            'author_player_id' => (int) ($prompt['author_player_id'] ?? $defaultAuthorPlayerId),
        ];
    }
}

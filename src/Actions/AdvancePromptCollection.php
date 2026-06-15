<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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

            $settings = collect(is_array($lockedRoom->settings) ? $lockedRoom->settings : []);

            if ($settings->get('phase') !== 'prompt_collection') {
                return false;
            }

            $promptCollection = collect($settings->get('prompt_collection', []));

            $requiredPerPlayer = max(1, (int) $promptCollection->get('required_per_player', 2));
            $submissions = $this->normalizeSubmissions($promptCollection->get('submissions', []));

            $playerTable = $lockedRoom->players()->getRelated()->getTable();

            $playerIds = $lockedRoom->players()
                ->orderBy(config('lobby-kit.table_prefix', 'lobby_kit_').'room_players.turn_order')
                ->pluck("{$playerTable}.id")
                ->map(static fn ($id): int => (int) $id);

            if ($playerIds->isEmpty()) {
                return false;
            }

            $totalPlayers = $playerIds->count();

            $completedPlayers = $playerIds
                ->filter(fn (int $playerId): bool => count($submissions[(string) $playerId] ?? []) >= $requiredPerPlayer)
                ->count();

            $expired = $this->isPromptCollectionExpired($promptCollection->get('ends_at'));

            if (! $expired && $completedPlayers < $totalPlayers) {
                return false;
            }

            /** @var list<array<string, mixed>> $customPrompts */
            $customPrompts = $playerIds
                ->map(function (int $playerId) use ($submissions, $requiredPerPlayer): array {
                    return collect($submissions[(string) $playerId] ?? [])
                        ->take($requiredPerPlayer)
                        ->map(fn (array $prompt): ?array => $this->normalizePromptEntry($prompt, $playerId))
                        ->filter(fn (?array $prompt): bool => $prompt !== null)
                        ->values()
                        ->all();
                })
                ->collapse()
                ->values()
                ->all();

            $nextSettings = $settings
                ->except(['prompt_collection'])
                ->put('phase', 'rounds');

            if ($customPrompts !== []) {
                $nextSettings = $nextSettings
                    ->put('custom_prompts', $customPrompts)
                    ->put('maxRounds', count($customPrompts));
            }

            $lockedRoom->update(['settings' => $nextSettings->all()]);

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

        $rawOptions = is_array($prompt['options'] ?? null) ? $prompt['options'] : [];

        return [
            'prompt' => (string) ($prompt['prompt'] ?? ''),
            'options' => collect($rawOptions)
                ->mapWithKeys(fn (mixed $value, mixed $key): array => [trim((string) $key) => trim((string) $value)])
                ->filter(fn (string $value, string $key): bool => $key !== '' && $value !== '')
                ->all(),
            'author_player_id' => (int) ($prompt['author_player_id'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $prompt
     * @return array<string, mixed>|null
     */
    private function normalizePromptEntry(array $prompt, int $defaultAuthorPlayerId): ?array
    {
        $promptText = trim((string) ($prompt['prompt'] ?? ''));
        $rawOptions = is_array($prompt['options'] ?? null) ? $prompt['options'] : [];

        /** @var array<string, string> $options */
        $options = collect($rawOptions)
            ->mapWithKeys(fn (mixed $value, mixed $key): array => [trim((string) $key) => trim((string) $value)])
            ->filter(fn (string $value, string $key): bool => $key !== '' && $value !== '')
            ->all();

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

<?php

namespace Workbench\App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use LloydieG\LaravelLobbyKit\Contracts\GameEngine;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\GameRoundTurn;
use LloydieG\LaravelLobbyKit\Models\Room;

class WorkbenchDemoGameEngine implements GameEngine
{
    public function identifier(): string
    {
        return 'workbench-demo';
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultSettings(): array
    {
        return [
            'minPlayers' => 2,
            'maxRounds' => 5,
            'round_timer_seconds' => 30,
            // Consumers can override with room settings like custom_prompts during a creation phase.
            'custom_prompts' => [],
        ];
    }

    public function startRound(Room $room, int $roundNumber): GameRound
    {
        $pivotTable = config('lobby-kit.table_prefix', 'lobby_kit_').'room_players';
        $scenario = $this->scenarioForRound($room, $roundNumber);

        $round = $room->gameRounds()->create([
            'round_number' => $roundNumber,
            'status' => 'active',
            'payload' => [
                'prompt' => $scenario['prompt'],
                'options' => $scenario['options'],
            ],
            'started_at' => now(),
            'ends_at' => $this->resolveRoundDeadline($room),
        ]);

        $players = $room->players()->orderBy("{$pivotTable}.turn_order")->get();

        foreach ($players as $index => $player) {
            $round->turns()->create([
                'player_id' => $player->id,
                'turn_order' => $index + 1,
                'payload' => null,
            ]);
        }

        return $round;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function submitTurn(GameRound $round, int $playerId, array $payload): void
    {
        $turn = $round->turns()->where('player_id', $playerId)->first();

        if (! $turn) {
            return;
        }

        $allowedChoices = $this->allowedChoices($round);
        $choice = (string) data_get($payload, 'choice', '');

        if (! in_array($choice, $allowedChoices, true)) {
            $choice = $allowedChoices[0] ?? 'A';
        }

        $turn->update([
            'payload' => [...$payload, 'choice' => $choice],
            'submitted_at' => now(),
        ]);
    }

    public function isRoundOver(GameRound $round): bool
    {
        if ($round->turns()->count() === 0) {
            return false;
        }

        return ! $round->turns()->whereNull('submitted_at')->exists();
    }

    /**
     * @return array<int, int>
     */
    public function calculateScores(GameRound $round): array
    {
        $submittedTurns = $round->turns->filter(
            fn (GameRoundTurn $turn): bool => $turn->submitted_at !== null
        );

        if ($submittedTurns->isEmpty()) {
            return $round->turns
                ->mapWithKeys(fn (GameRoundTurn $turn): array => [$turn->player_id => 0])
                ->all();
        }

        $choiceCounts = $submittedTurns
            ->map(fn (GameRoundTurn $turn): string => (string) data_get($turn->payload, 'choice', ''))
            ->filter(fn (string $choice): bool => in_array($choice, $this->allowedChoices($round), true))
            ->countBy();

        $mostPopularCount = (int) $choiceCounts->max();

        return $round->turns->mapWithKeys(function (GameRoundTurn $turn) use ($choiceCounts, $mostPopularCount): array {
            if ($turn->submitted_at === null) {
                return [$turn->player_id => 0];
            }

            $choice = (string) data_get($turn->payload, 'choice', '');
            $pickedCount = (int) ($choiceCounts[$choice] ?? 0);
            $points = $pickedCount > 0 ? 1 : 0;

            // Reward matching the room's vibe (majority choice) for social gameplay.
            if ($pickedCount > 0 && $pickedCount === $mostPopularCount) {
                $points += 1;
            }

            return [$turn->player_id => $points];
        })->all();
    }

    public function isGameOver(Room $room): bool
    {
        $maxRounds = (int) ($room->settings['maxRounds'] ?? $this->defaultSettings()['maxRounds']);

        return (int) $room->gameRounds()->max('round_number') >= $maxRounds;
    }

    /**
     * @return array<int, array{player_id: int, total_score: int, rank: int}>
     */
    public function getFinalResults(Room $room): array
    {
        $totals = $room->gameRounds()
            ->with('turns')
            ->get()
            ->flatMap(fn (GameRound $round) => $round->turns)
            ->groupBy('player_id')
            ->map(fn (Collection $turns, int $playerId) => [
                'player_id' => $playerId,
                'total_score' => (int) $turns->sum(fn (GameRoundTurn $turn) => $turn->score ?? 0),
            ])
            ->sortByDesc('total_score')
            ->values();

        return $totals->map(function (array $result, int $index): array {
            return [
                'player_id' => (int) $result['player_id'],
                'total_score' => (int) $result['total_score'],
                'rank' => $index + 1,
            ];
        })->all();
    }

    /**
     * @return array{prompt: string, options: array<string, string>}
     */
    private function scenarioForRound(Room $room, int $roundNumber): array
    {
        $customPrompts = $this->normalizePromptPool((array) ($room->settings['custom_prompts'] ?? []));
        $promptPool = $customPrompts !== [] ? $customPrompts : $this->defaultPromptPool();

        $index = max($roundNumber - 1, 0);

        return $promptPool[$index] ?? $this->fallbackScenario();
    }

    /**
     * @return array<int, array{prompt: string, options: array<string, string>}>
     */
    private function defaultPromptPool(): array
    {
        return [
            [
                'prompt' => 'Would you rather only whisper or only shout for a day?',
                'options' => [
                    'A' => 'Whisper only',
                    'B' => 'Shout only',
                ],
            ],
            [
                'prompt' => 'Would you rather always be 10 minutes early or 10 minutes late?',
                'options' => [
                    'A' => 'Always early',
                    'B' => 'Always late',
                ],
            ],
            [
                'prompt' => 'Would you rather have unlimited pizza or unlimited tacos?',
                'options' => [
                    'A' => 'Unlimited pizza',
                    'B' => 'Unlimited tacos',
                ],
            ],
            [
                'prompt' => 'Would you rather have a pause button for life or a rewind button?',
                'options' => [
                    'A' => 'Pause life',
                    'B' => 'Rewind life',
                ],
            ],
            [
                'prompt' => 'Would you rather have perfect memory or perfect luck?',
                'options' => [
                    'A' => 'Perfect memory',
                    'B' => 'Perfect luck',
                ],
            ],
        ];
    }

    /**
     * @param  array<int, mixed>  $promptPool
     * @return array<int, array{prompt: string, options: array<string, string>}>
     */
    private function normalizePromptPool(array $promptPool): array
    {
        return collect($promptPool)
            ->map(function (mixed $entry): ?array {
                if (! is_array($entry)) {
                    return null;
                }

                $prompt = trim((string) ($entry['prompt'] ?? ''));

                if ($prompt === '') {
                    return null;
                }

                $rawOptions = is_array($entry['options'] ?? null) ? $entry['options'] : [];
                $options = [];

                foreach ($rawOptions as $key => $value) {
                    $optionKey = trim((string) $key);
                    $label = trim((string) $value);

                    if ($optionKey === '' || $label === '') {
                        continue;
                    }

                    $options[$optionKey] = $label;
                }

                if ($options === []) {
                    $options = $this->fallbackScenario()['options'];
                }

                return [
                    'prompt' => $prompt,
                    'options' => $options,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array{prompt: string, options: array<string, string>}
     */
    private function fallbackScenario(): array
    {
        return [
            'prompt' => 'Would you rather choose option A or option B?',
            'options' => [
                'A' => 'Option A',
                'B' => 'Option B',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function allowedChoices(GameRound $round): array
    {
        $options = (array) data_get($round->payload, 'options', []);
        $allowedChoices = array_map(static fn (string $key): string => (string) $key, array_keys($options));

        return $allowedChoices !== [] ? $allowedChoices : ['A', 'B'];
    }

    private function resolveRoundDeadline(Room $room): ?Carbon
    {
        $seconds = (int) ($room->settings['round_timer_seconds'] ?? $this->defaultSettings()['round_timer_seconds'] ?? 0);

        if ($seconds <= 0) {
            return null;
        }

        return now()->addSeconds($seconds);
    }
}

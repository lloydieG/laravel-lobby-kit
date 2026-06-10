<?php

namespace LloydieG\LaravelLobbyKit\Testing;

use LloydieG\LaravelLobbyKit\Contracts\GameEngine;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Room;

class FakeGameEngine implements GameEngine
{
    public bool $roundShouldEnd = false;

    public bool $gameShouldEnd = false;

    /** @var array<int, int> */
    public array $scores = [];

    /** @var array<int, array{player_id: int, total_score: int, rank: int}> */
    public array $finalResults = [];

    public function identifier(): string
    {
        return 'fake';
    }

    /** @return array<string, mixed> */
    public function defaultSettings(): array
    {
        return [
            'minPlayers' => 2,
            'roundCount' => 3,
        ];
    }

    public function startRound(Room $room, int $roundNumber): GameRound
    {
        return GameRound::create([
            'room_id' => $room->id,
            'round_number' => $roundNumber,
            'started_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $payload */
    public function submitTurn(GameRound $round, int $playerId, array $payload): void {}

    public function isRoundOver(GameRound $round): bool
    {
        return $this->roundShouldEnd;
    }

    /** @return array<int, int> */
    public function calculateScores(GameRound $round): array
    {
        return $this->scores;
    }

    public function isGameOver(Room $room): bool
    {
        return $this->gameShouldEnd;
    }

    /** @return array<int, array{player_id: int, total_score: int, rank: int}> */
    public function getFinalResults(Room $room): array
    {
        return $this->finalResults;
    }
}

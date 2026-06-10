<?php

namespace LloydieG\LaravelLobbyKit\Contracts;

use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Room;

interface GameEngine
{
    /**
     * Get the engine's unique identifier (e.g., 'would-you-rather', 'comical').
     */
    public function identifier(): string;

    /**
     * Get the default settings for this game.
     *
     * @return array<string, mixed>
     */
    public function defaultSettings(): array;

    /**
     * Start a new round. Returns the created round.
     */
    public function startRound(Room $room, int $roundNumber): GameRound;

    /**
     * Submit a player's turn for the current round.
     *
     * @param  array<string, mixed>  $payload  Game-specific turn data
     */
    public function submitTurn(GameRound $round, int $playerId, array $payload): void;

    /**
     * Check if the current round is complete (all turns submitted, timer expired, etc.)
     */
    public function isRoundOver(GameRound $round): bool;

    /**
     * Calculate scores for the completed round.
     *
     * @return array<int, int> Player ID => points earned this round
     */
    public function calculateScores(GameRound $round): array;

    /**
     * Check if the entire game is over (all rounds played).
     */
    public function isGameOver(Room $room): bool;

    /**
     * Get the final results/rankings.
     *
     * @return array<int, array{player_id: int, total_score: int, rank: int}>
     */
    public function getFinalResults(Room $room): array;
}

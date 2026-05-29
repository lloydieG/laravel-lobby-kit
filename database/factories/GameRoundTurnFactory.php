<?php

namespace LloydieG\LaravelLobbyKit\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\GameRoundTurn;
use LloydieG\LaravelLobbyKit\Models\Player;

/**
 * @extends Factory<GameRoundTurn>
 */
class GameRoundTurnFactory extends Factory
{
    protected $model = GameRoundTurn::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'game_round_id' => GameRound::factory(),
            'player_id' => Player::factory(),
            'turn_order' => null,
            'payload' => null,
            'submitted_at' => null,
        ];
    }

    public function submitted(): static
    {
        return $this->state([
            'submitted_at' => now(),
            'payload' => ['answer' => fake()->sentence()],
        ]);
    }
}

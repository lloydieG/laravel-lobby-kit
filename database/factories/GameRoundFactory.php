<?php

namespace LloydieG\LaravelLobbyKit\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Room;

/**
 * @extends Factory<GameRound>
 */
class GameRoundFactory extends Factory
{
    protected $model = GameRound::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'round_number' => 1,
            'status' => 'pending',
            'payload' => null,
            'started_at' => null,
            'finished_at' => null,
        ];
    }

    public function started(): static
    {
        return $this->state([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
    }

    public function finished(): static
    {
        return $this->state([
            'status' => 'completed',
            'started_at' => now()->subMinutes(5),
            'finished_at' => now(),
        ]);
    }
}

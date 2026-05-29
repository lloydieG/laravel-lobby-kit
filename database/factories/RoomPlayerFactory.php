<?php

namespace LloydieG\LaravelLobbyKit\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\Models\RoomPlayer;

/**
 * @extends Factory<RoomPlayer>
 */
class RoomPlayerFactory extends Factory
{
    protected $model = RoomPlayer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'player_id' => Player::factory(),
            'is_host' => false,
            'is_connected' => true,
            'turn_order' => null,
            'joined_at' => now(),
        ];
    }

    public function asHost(): static
    {
        return $this->state(['is_host' => true]);
    }

    public function disconnected(): static
    {
        return $this->state(['is_connected' => false]);
    }
}

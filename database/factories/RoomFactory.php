<?php

namespace LloydieG\LaravelLobbyKit\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Waiting;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $codeLength = config('lobby-kit.room_code_length', 4);

        return [
            'code' => strtoupper(Str::random($codeLength)),
            'host_player_id' => Player::factory(),
            'state' => Waiting::class,
            'max_players' => config('lobby-kit.max_players', 8),
            'settings' => null,
        ];
    }

    public function withPlayers(int $count = 3): static
    {
        return $this->afterCreating(function (Room $room) use ($count) {
            $players = Player::factory()->count($count)->create();

            foreach ($players as $index => $player) {
                $room->players()->attach($player, [
                    'is_host' => $index === 0,
                    'is_connected' => true,
                    'turn_order' => $index + 1,
                    'joined_at' => now(),
                ]);
            }
        });
    }
}

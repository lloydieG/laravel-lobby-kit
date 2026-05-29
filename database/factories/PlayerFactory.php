<?php

namespace LloydieG\LaravelLobbyKit\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use LloydieG\LaravelLobbyKit\Models\Player;

/**
 * @extends Factory<Player>
 */
class PlayerFactory extends Factory
{
    protected $model = Player::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'token' => Str::random(64),
            'display_name' => fake()->userName(),
            'user_id' => null,
            'metadata' => null,
        ];
    }

    public function withDisplayName(string $name): static
    {
        return $this->state(['display_name' => $name]);
    }
}

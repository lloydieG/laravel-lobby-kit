<?php

namespace LloydieG\LaravelLobbyKit\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $game_round_id
 * @property int $player_id
 * @property int|null $turn_order
 * @property array<string, mixed>|null $payload
 * @property Carbon|null $submitted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class GameRoundTurn extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'turn_order' => 'integer',
            'payload' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    public function getTable(): string
    {
        return config('lobby-kit.table_prefix', 'lobby_kit_').'game_round_turns';
    }

    /**
     * @return BelongsTo<GameRound, $this>
     */
    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }
}

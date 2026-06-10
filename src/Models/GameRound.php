<?php

namespace LloydieG\LaravelLobbyKit\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $room_id
 * @property int $round_number
 * @property string $status
 * @property array<string, mixed>|null $payload
 * @property Carbon|null $started_at
 * @property Carbon|null $ends_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class GameRound extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'round_number' => 'integer',
            'payload' => 'array',
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function getTable(): string
    {
        return config('lobby-kit.table_prefix', 'lobby_kit_').'game_rounds';
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return HasMany<GameRoundTurn, $this>
     */
    public function turns(): HasMany
    {
        return $this->hasMany(GameRoundTurn::class);
    }

    public function isComplete(): bool
    {
        return $this->finished_at !== null;
    }
}

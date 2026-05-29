<?php

namespace LloydieG\LaravelLobbyKit\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Player extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function getTable(): string
    {
        return config('lobby-kit.table_prefix', 'lobby_kit_').'players';
    }

    /**
     * @return BelongsToMany<Room, $this>
     */
    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(
            Room::class,
            config('lobby-kit.table_prefix', 'lobby_kit_').'room_players',
        )
            ->withPivot(['is_host', 'is_connected', 'turn_order', 'joined_at'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<RoomPlayer, $this>
     */
    public function roomPlayers(): HasMany
    {
        return $this->hasMany(RoomPlayer::class);
    }

    /**
     * @return HasMany<GameRoundTurn, $this>
     */
    public function gameRoundTurns(): HasMany
    {
        return $this->hasMany(GameRoundTurn::class);
    }

    /**
     * @return HasMany<Room, $this>
     */
    public function hostedRooms(): HasMany
    {
        return $this->hasMany(Room::class, 'host_player_id');
    }
}

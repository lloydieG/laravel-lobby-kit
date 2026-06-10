<?php

namespace LloydieG\LaravelLobbyKit\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $token
 * @property string|null $display_name
 * @property int|null $user_id
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Player extends Model implements AuthenticatableContract
{
    use Authenticatable;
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

<?php

namespace LloydieG\LaravelLobbyKit\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LloydieG\LaravelLobbyKit\States\RoomState;
use Spatie\ModelStates\HasStates;

/**
 * @property int $id
 * @property string $code
 * @property int $host_player_id
 * @property RoomState $state
 * @property int $max_players
 * @property array<string, mixed>|null $settings
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Room extends Model
{
    use HasFactory;
    use HasStates;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => RoomState::class,
            'settings' => 'array',
            'max_players' => 'integer',
        ];
    }

    public function getTable(): string
    {
        return config('lobby-kit.table_prefix', 'lobby_kit_').'rooms';
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function hostPlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'host_player_id');
    }

    /**
     * @return BelongsToMany<Player, $this>
     */
    public function players(): BelongsToMany
    {
        return $this->belongsToMany(
            Player::class,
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
     * @return BelongsToMany<Player, $this>
     */
    public function connectedPlayers(): BelongsToMany
    {
        return $this->players()->wherePivot('is_connected', true);
    }

    /**
     * @return HasMany<GameRound, $this>
     */
    public function gameRounds(): HasMany
    {
        return $this->hasMany(GameRound::class);
    }

    public function currentRound(): ?GameRound
    {
        return $this->gameRounds()->latest('round_number')->first();
    }
}

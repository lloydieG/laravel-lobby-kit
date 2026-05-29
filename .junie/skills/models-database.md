# Skill: Models & Database

Activate this skill when creating or modifying Eloquent models, migrations, or factories.

## Table Naming

All tables MUST use the configurable prefix:

```php
$tablePrefix = config('lobby-kit.table_prefix', 'lobby_kit_');
```

Tables in this package:
- `{prefix}players` — guest players identified by cookie token
- `{prefix}rooms` — game rooms with unique codes
- `{prefix}room_players` — pivot: which players are in which room (with is_host, is_connected)
- `{prefix}game_rounds` — rounds within a room's game session
- `{prefix}game_round_turns` — individual turns within a round

## Migration Stub Pattern

Migrations are `.php.stub` files in `database/migrations/`. They use `return new class extends Migration` anonymous class pattern.

```php
// database/migrations/create_lobby_kit_players_table.php.stub
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('lobby-kit.table_prefix', 'lobby_kit_') . 'players', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique(); // cookie-based identity
            $table->string('display_name')->nullable();
            $table->json('metadata')->nullable(); // avatar, colour, etc.
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('lobby-kit.table_prefix', 'lobby_kit_') . 'players');
    }
};
```

## Model Pattern

```php
namespace LloydieG\LaravelLobbyKit\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Player extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function getTable(): string
    {
        return config('lobby-kit.table_prefix', 'lobby_kit_') . 'players';
    }

    // Relationships...
    public function rooms()
    {
        return $this->belongsToMany(Room::class, config('lobby-kit.table_prefix', 'lobby_kit_') . 'room_players')
            ->withPivot(['is_host', 'is_connected', 'joined_at'])
            ->withTimestamps();
    }
}
```

## Factory Pattern

```php
namespace LloydieG\LaravelLobbyKit\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use LloydieG\LaravelLobbyKit\Models\Player;

class PlayerFactory extends Factory
{
    protected $model = Player::class;

    public function definition(): array
    {
        return [
            'token' => Str::random(64),
            'display_name' => fake()->userName(),
            'metadata' => null,
        ];
    }
}
```

## Key Relationships

- Room hasMany RoomPlayers (pivot model)
- Room hasMany GameRounds
- GameRound hasMany GameRoundTurns
- Player belongsToMany Rooms through RoomPlayers
- RoomPlayer belongs to both Room and Player

## Rules

- NEVER use `$table->string('room_code')` without a unique index.
- ALWAYS include `$table->timestamps()`.
- The `rooms` table MUST have a `status` enum: `waiting`, `playing`, `finished`.
- The `room_players` pivot MUST track `is_connected` (boolean) for reconnection.
- Use `$table->foreignId()->constrained()` and reference the config-derived table name.


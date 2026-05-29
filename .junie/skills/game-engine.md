# Skill: Game Engine Contracts

Activate this skill when working on the GameEngine interface, game rounds, turns, or scoring.

## GameEngine Contract

This is the **core contract** that consuming applications implement. The package provides the interface and base classes — never a concrete game implementation.

```php
namespace LloydieG\LaravelLobbyKit\Contracts;

use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Room;

interface GameEngine
{
    /**
     * Get the engine's unique identifier (e.g., 'would-you-rather', 'comical').
     */
    public function identifier(): string;

    /**
     * Get the default settings for this game.
     *
     * @return array<string, mixed>
     */
    public function defaultSettings(): array;

    /**
     * Start a new round. Returns the created round.
     */
    public function startRound(Room $room, int $roundNumber): GameRound;

    /**
     * Submit a player's turn for the current round.
     *
     * @param array<string, mixed> $payload  Game-specific turn data
     */
    public function submitTurn(GameRound $round, int $playerId, array $payload): void;

    /**
     * Check if the current round is complete (all turns submitted, timer expired, etc.)
     */
    public function isRoundOver(GameRound $round): bool;

    /**
     * Calculate scores for the completed round.
     *
     * @return array<int, int>  Player ID => points earned this round
     */
    public function calculateScores(GameRound $round): array;

    /**
     * Check if the entire game is over (all rounds played).
     */
    public function isGameOver(Room $room): bool;

    /**
     * Get the final results/rankings.
     *
     * @return array<int, array{player_id: int, total_score: int, rank: int}>
     */
    public function getFinalResults(Room $room): array;
}
```

## BaseGameSettings

A base value object that all games can extend:

```php
namespace LloydieG\LaravelLobbyKit\Support;

class BaseGameSettings
{
    public function __construct(
        public int $maxPlayers = 8,
        public int $minPlayers = 2,
        public int $roundCount = 3,
        public int $turnTimeoutSeconds = 30,
        public bool $allowLateJoin = false,
    ) {}

    /**
     * @param array<string, mixed> $overrides
     */
    public static function fromArray(array $overrides = []): static
    {
        return new static(...array_merge(
            (new static())->toArray(),
            $overrides,
        ));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
```

## Game Lifecycle Flow

```
1. Host creates room → Room(status: waiting)
2. Players join → RoomPlayer records created
3. Host starts game → LobbyKit::startGame(room, engine)
   └─ Room status → playing
   └─ engine->startRound(room, 1) → GameRound created
   └─ RoundStarted event broadcast
4. Players submit turns → engine->submitTurn(round, playerId, payload)
   └─ GameRoundTurn records created
   └─ Check engine->isRoundOver(round)
5. Round ends → engine->calculateScores(round)
   └─ RoundFinished event broadcast
   └─ If engine->isGameOver(room) → GameFinished event
   └─ Else → engine->startRound(room, nextNumber)
6. Game over → Room status → finished
   └─ engine->getFinalResults(room)
```

## GameRound Model

```php
// Key fields:
- id
- room_id (FK)
- round_number (int)
- engine_data (json) — game-specific round state (prompts, assignments, etc.)
- started_at (timestamp)
- finished_at (timestamp, nullable)
```

## GameRoundTurn Model

```php
// Key fields:
- id
- game_round_id (FK)
- player_id (FK)
- payload (json) — game-specific turn data (answer, drawing, vote, etc.)
- submitted_at (timestamp)
- score (int, nullable) — filled after scoring
```

## Rules

- ✅ The package orchestrates game flow (start round, check completion, score, advance)
- ✅ The GameEngine decides WHAT happens (game rules, valid moves, scoring logic)
- ❌ The package NEVER knows about specific game content (drawings, prompts, etc.)
- ❌ GameEngine implementations NEVER go in this package
- ✅ The `engine_data` and `payload` JSON columns let games store arbitrary structured data
- ✅ Timeout handling is the package's responsibility (configurable per-game via settings)

## Testing the Contract

The package should include a `FakeGameEngine` in its test helpers:

```php
namespace LloydieG\LaravelLobbyKit\Testing;

use LloydieG\LaravelLobbyKit\Contracts\GameEngine;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Room;

class FakeGameEngine implements GameEngine
{
    public bool $roundShouldEnd = false;
    public bool $gameShouldEnd = false;

    public function identifier(): string { return 'fake'; }
    public function defaultSettings(): array { return []; }

    public function startRound(Room $room, int $roundNumber): GameRound
    {
        return GameRound::create([
            'room_id' => $room->id,
            'round_number' => $roundNumber,
            'started_at' => now(),
        ]);
    }

    public function submitTurn(GameRound $round, int $playerId, array $payload): void {}
    public function isRoundOver(GameRound $round): bool { return $this->roundShouldEnd; }
    public function calculateScores(GameRound $round): array { return []; }
    public function isGameOver(Room $room): bool { return $this->gameShouldEnd; }
    public function getFinalResults(Room $room): array { return []; }
}
```


# Skill: State Machines (spatie/laravel-model-states)

Activate this skill when working with room lifecycle, status transitions, or any model state management.

## Why State Machines

- Makes **impossible states impossible** — you can't accidentally set a room to "playing" without meeting preconditions.
- Transitions are **explicit and auditable** — no hidden string comparisons scattered through codebase.
- Guards enforce **business rules at the transition level** — e.g., "can only start game if min_players met".
- **Testable** — test that valid transitions work AND that invalid ones are rejected.
- **DX** — consumers can hook into state transitions via Laravel events.

## Package: spatie/laravel-model-states

Docs: https://spatie.be/docs/laravel-model-states/v2/01-introduction

## Room States

```
src/States/
├── RoomState.php      # Abstract base state
├── Waiting.php        # Lobby open — accepting joins
├── Playing.php        # Game in progress
└── Finished.php       # Game over — showing results
```

### Abstract Base State

```php
namespace LloydieG\LaravelLobbyKit\States;

use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class RoomState extends State
{
    abstract public function label(): string;

    abstract public function canJoin(): bool;

    abstract public function canStart(): bool;

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Waiting::class)
            ->allowTransition(Waiting::class, Playing::class, StartGameTransition::class)
            ->allowTransition(Playing::class, Finished::class, FinishGameTransition::class)
            ->allowTransition(Finished::class, Waiting::class); // Rematch
    }
}
```

### Concrete States

```php
namespace LloydieG\LaravelLobbyKit\States;

class Waiting extends RoomState
{
    public function label(): string
    {
        return 'waiting';
    }

    public function canJoin(): bool
    {
        return true;
    }

    public function canStart(): bool
    {
        return true;
    }
}
```

```php
namespace LloydieG\LaravelLobbyKit\States;

class Playing extends RoomState
{
    public function label(): string
    {
        return 'playing';
    }

    public function canJoin(): bool
    {
        return config('lobby-kit.allow_late_join', false);
    }

    public function canStart(): bool
    {
        return false; // Already playing
    }
}
```

```php
namespace LloydieG\LaravelLobbyKit\States;

class Finished extends RoomState
{
    public function label(): string
    {
        return 'finished';
    }

    public function canJoin(): bool
    {
        return false;
    }

    public function canStart(): bool
    {
        return false;
    }
}
```

## Transition Classes (with Guards)

```php
namespace LloydieG\LaravelLobbyKit\States;

use LloydieG\LaravelLobbyKit\Exceptions\NotEnoughPlayersException;
use LloydieG\LaravelLobbyKit\Models\Room;
use Spatie\ModelStates\Transition;

class StartGameTransition extends Transition
{
    public function __construct(
        private Room $room,
    ) {}

    public function handle(): Room
    {
        $minPlayers = config('lobby-kit.min_players', 2);

        if ($this->room->connectedPlayers()->count() < $minPlayers) {
            throw new NotEnoughPlayersException(
                "Need at least {$minPlayers} connected players to start."
            );
        }

        $this->room->state = new Playing($this->room);
        $this->room->save();

        return $this->room;
    }
}
```

## Model Integration

```php
namespace LloydieG\LaravelLobbyKit\Models;

use Illuminate\Database\Eloquent\Model;
use LloydieG\LaravelLobbyKit\States\RoomState;
use Spatie\ModelStates\HasStates;

class Room extends Model
{
    use HasStates;

    protected $casts = [
        'state' => RoomState::class,
    ];

    // ...
}
```

## Migration Column

```php
$table->string('state')->default('waiting'); // spatie/model-states stores the state class short name
```

## Using States in Actions

```php
// In CreateRoom action:
$room = Room::create([
    'code' => $this->codeGenerator->generate(),
    'state' => Waiting::class, // Explicit initial state
]);

// In StartGame action:
$room->state->transitionTo(Playing::class); // Uses StartGameTransition guard

// Checking state:
if ($room->state->canJoin()) { ... }
if ($room->state instanceof Playing) { ... }
```

## Testing State Transitions

```php
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Playing;
use LloydieG\LaravelLobbyKit\States\Waiting;
use LloydieG\LaravelLobbyKit\Exceptions\NotEnoughPlayersException;
use Spatie\ModelStates\Exceptions\TransitionNotFound;

it('transitions from waiting to playing when enough players', function () {
    $room = Room::factory()
        ->withPlayers(3)
        ->create();

    $room->state->transitionTo(Playing::class);

    expect($room->fresh()->state)->toBeInstanceOf(Playing::class);
});

it('rejects transition to playing with insufficient players', function () {
    $room = Room::factory()
        ->withPlayers(1)
        ->create();

    $room->state->transitionTo(Playing::class);
})->throws(NotEnoughPlayersException::class);

it('rejects invalid transitions', function () {
    $room = Room::factory()->create(['state' => Playing::class]);

    $room->state->transitionTo(Waiting::class); // Playing → Waiting not allowed
})->throws(TransitionNotFound::class);

it('allows rematch (finished → waiting)', function () {
    $room = Room::factory()->create(['state' => Finished::class]);

    $room->state->transitionTo(Waiting::class);

    expect($room->fresh()->state)->toBeInstanceOf(Waiting::class);
});
```

## Rules

- ✅ ALWAYS use state transitions — never `$room->update(['state' => 'playing'])`
- ✅ States have behaviour methods (`canJoin()`, `canStart()`) — use them for guards
- ✅ Transition classes enforce preconditions (min players, host connected, etc.)
- ✅ Test both happy path transitions AND rejection of invalid transitions
- ❌ NEVER compare state as a string — use `instanceof` or state methods
- ❌ NEVER skip the transition class when business rules need enforcement


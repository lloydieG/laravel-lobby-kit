# Skill: Livewire Components

Activate this skill when creating or modifying Livewire components provided by the package.

## Component Location

Package Livewire components live in `src/Livewire/`. They are registered in the service provider.

## Base Component Pattern

```php
namespace LloydieG\LaravelLobbyKit\Livewire;

use Livewire\Component;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\Models\Player;

class Lobby extends Component
{
    public ?Room $room = null;
    public ?Player $currentPlayer = null;
    public string $joinCode = '';
    public string $displayName = '';

    public function mount(): void
    {
        $this->currentPlayer = request()->attributes->get('lobby_kit_player');
    }

    public function createRoom(): void
    {
        // Delegates to Action class — NO business logic here
        $this->room = app(\LloydieG\LaravelLobbyKit\Actions\CreateRoom::class)
            ->execute($this->currentPlayer, $this->displayName);
    }

    public function joinRoom(): void
    {
        // Delegates to Action class
        $this->room = app(\LloydieG\LaravelLobbyKit\Actions\JoinRoom::class)
            ->execute($this->joinCode, $this->currentPlayer);
    }

    public function render()
    {
        return view('lobby-kit::lobby');
    }
}
```

## Critical Rules for Livewire Components

1. **ZERO business logic in components.** Components call Action classes.
2. **Components are thin wrappers** — they handle:
   - User input binding (properties)
   - Calling actions
   - Returning views
   - Real-time event listeners (getListeners)
3. **All state mutations** happen via Actions, which fire Events.
4. **Real-time updates** come through Echo listeners on the component:

```php
protected function getListeners(): array
{
    return [
        "echo-presence:lobby-kit.room.{$this->room->code},lobby-kit.player-joined" => 'handlePlayerJoined',
        "echo-presence:lobby-kit.room.{$this->room->code},lobby-kit.player-left" => 'handlePlayerLeft',
    ];
}

public function handlePlayerJoined(array $payload): void
{
    // Just refresh the players list from DB
    $this->room->refresh();
}
```

## View Location

Views live in `resources/views/` and are namespaced as `lobby-kit::`:
- `resources/views/lobby.blade.php`
- `resources/views/scoreboard.blade.php`
- `resources/views/components/room-code-display.blade.php`
- `resources/views/components/player-list.blade.php`

## View Registration in Service Provider

```php
$package
    ->name('lobby-kit')
    ->hasViews('lobby-kit');
```

Consumers can publish and override views:
```bash
php artisan vendor:publish --tag=lobby-kit-views
```

## Components Provided by the Package

| Component | Purpose | View |
|-----------|---------|------|
| `Lobby` | Room creation + join by code + player list | `lobby-kit::lobby` |
| `Scoreboard` | Final results display | `lobby-kit::scoreboard` |

## Consumer Extension Pattern

Consumers can extend package components:

```php
// In the consuming app:
class MyCustomLobby extends \LloydieG\LaravelLobbyKit\Livewire\Lobby
{
    public function render()
    {
        return view('my-game.lobby'); // Their own view
    }
}
```

## Testing Livewire Components

```php
use Livewire\Livewire;
use LloydieG\LaravelLobbyKit\Livewire\Lobby;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

it('can create a room from the lobby component', function () {
    $player = Player::factory()->create(['display_name' => 'TestHost']);

    Livewire::test(Lobby::class)
        ->set('currentPlayer', $player)
        ->set('displayName', 'TestHost')
        ->call('createRoom')
        ->assertSet('room', fn ($room) => $room instanceof Room);
});

it('can join a room by code', function () {
    $room = Room::factory()->create(['code' => 'ABCD']);
    $player = Player::factory()->create();

    Livewire::test(Lobby::class)
        ->set('currentPlayer', $player)
        ->set('joinCode', 'ABCD')
        ->call('joinRoom')
        ->assertSet('room.id', $room->id);
});
```

## Rules

- ❌ NEVER put query logic in Livewire components
- ❌ NEVER dispatch events from components — Actions fire events
- ❌ NEVER access `DB::` or build queries in components
- ✅ Components are testable with `Livewire::test()`
- ✅ Keep component properties simple (primitives, models)
- ✅ Use `#[Computed]` for derived data instead of storing redundant state


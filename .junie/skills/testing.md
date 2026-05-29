# Skill: Testing

Activate this skill when writing or modifying tests.

## Test Structure

```
tests/
├── Pest.php              # Base TestCase binding
├── TestCase.php          # Orchestra Testbench base class
├── ArchTest.php          # Architecture rules
├── Feature/
│   ├── CreateRoomTest.php
│   ├── JoinRoomTest.php
│   ├── KickPlayerTest.php
│   ├── ReconnectionTest.php
│   ├── GameLifecycleTest.php
│   ├── BroadcastingTest.php
│   └── Livewire/
│       ├── LobbyComponentTest.php
│       └── ScoreboardComponentTest.php
└── Unit/
    ├── RoomCodeGeneratorTest.php
    ├── CookieTokenManagerTest.php
    └── Models/
        ├── RoomTest.php
        └── PlayerTest.php
```

## TestCase Setup

```php
namespace LloydieG\LaravelLobbyKit\Tests;

use Illuminate\Database\Eloquent\Factories\Factory;
use Orchestra\Testbench\TestCase as Orchestra;
use LloydieG\LaravelLobbyKit\LaravelLobbyKitServiceProvider;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Factory::guessFactoryNamesUsing(
            fn (string $modelName) => 'LloydieG\\LaravelLobbyKit\\Database\\Factories\\' . class_basename($modelName) . 'Factory'
        );
    }

    protected function getPackageProviders($app): array
    {
        return [
            LaravelLobbyKitServiceProvider::class,
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }
}
```

## Pest.php

```php
<?php

use LloydieG\LaravelLobbyKit\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(TestCase::class)->in(__DIR__);
uses(RefreshDatabase::class)->in('Feature');
```

## Test Patterns

### Feature Test (Action)
```php
use LloydieG\LaravelLobbyKit\Actions\CreateRoom;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

it('creates a room with the player as host', function () {
    $player = Player::factory()->create(['display_name' => 'HostPlayer']);

    $room = app(CreateRoom::class)->execute($player);

    expect($room)->toBeInstanceOf(Room::class)
        ->and($room->code)->toHaveLength(4)
        ->and($room->players)->toHaveCount(1)
        ->and($room->players->first()->pivot->is_host)->toBeTrue();
});
```

### Event Assertion
```php
use Illuminate\Support\Facades\Event;
use LloydieG\LaravelLobbyKit\Events\PlayerJoined;
use LloydieG\LaravelLobbyKit\Actions\JoinRoom;

it('dispatches PlayerJoined event', function () {
    Event::fake([PlayerJoined::class]);

    $room = Room::factory()->create();
    $player = Player::factory()->create();

    app(JoinRoom::class)->execute($room->code, $player);

    Event::assertDispatched(PlayerJoined::class);
});
```

### Broadcast Assertion
```php
use Illuminate\Support\Facades\Event;
use LloydieG\LaravelLobbyKit\Events\PlayerJoined;
use Illuminate\Broadcasting\PresenceChannel;

it('broadcasts on the correct presence channel', function () {
    $room = Room::factory()->create(['code' => 'TEST']);
    $player = Player::factory()->create();

    $event = new PlayerJoined($room, $player);

    expect($event->broadcastOn())->toContainOnlyInstancesOf(PresenceChannel::class)
        ->and($event->broadcastOn()[0]->name)->toBe('presence-lobby-kit.room.TEST')
        ->and($event->broadcastAs())->toBe('lobby-kit.player-joined');
});
```

### Livewire Component Test
```php
use Livewire\Livewire;
use LloydieG\LaravelLobbyKit\Livewire\Lobby;
use LloydieG\LaravelLobbyKit\Models\Player;

it('creates a room from the lobby component', function () {
    $player = Player::factory()->create();

    Livewire::test(Lobby::class)
        ->set('currentPlayer', $player)
        ->set('displayName', 'Tester')
        ->call('createRoom')
        ->assertSet('room', fn ($room) => $room !== null);
});
```

### Exception Test
```php
use LloydieG\LaravelLobbyKit\Actions\JoinRoom;
use LloydieG\LaravelLobbyKit\Exceptions\RoomFullException;

it('throws when room is full', function () {
    $room = Room::factory()->full()->create();
    $player = Player::factory()->create();

    app(JoinRoom::class)->execute($room->code, $player);
})->throws(RoomFullException::class);
```

## Architecture Tests (ArchTest.php)

```php
arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->each->not->toBeUsed();

arch('actions are invokable or have execute method')
    ->expect('LloydieG\LaravelLobbyKit\Actions')
    ->toHaveMethod('execute');

arch('events implement ShouldBroadcast')
    ->expect('LloydieG\LaravelLobbyKit\Events')
    ->toImplement(\Illuminate\Contracts\Broadcasting\ShouldBroadcast::class);

arch('models extend Eloquent Model')
    ->expect('LloydieG\LaravelLobbyKit\Models')
    ->toExtend(\Illuminate\Database\Eloquent\Model::class);

arch('contracts are interfaces')
    ->expect('LloydieG\LaravelLobbyKit\Contracts')
    ->toBeInterfaces();
```

## Rules

- ✅ Every new Action gets a test in `tests/Feature/`
- ✅ Every new Model gets relationship tests in `tests/Unit/Models/`
- ✅ Every new Event gets a broadcast channel + payload test
- ✅ Use factories for ALL model creation
- ✅ Use `RefreshDatabase` in Feature tests
- ❌ NEVER use `$this->artisan()` — use `$this->app->make(Action::class)->execute()`
- ❌ NEVER test private methods directly — test via public API
- ❌ NEVER skip running `composer test` before committing


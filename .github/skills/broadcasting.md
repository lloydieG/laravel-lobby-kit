# Skill: Real-time & Broadcasting

Activate this skill when working with WebSockets, presence channels, broadcast events, or Reverb.

## Channel Naming Convention

```
presence-lobby-kit.room.{roomCode}
```

All channels are **presence** channels — this gives us automatic join/leave hooks that sync `is_connected`.

## Channel Auth Class Pattern

```php
namespace LloydieG\LaravelLobbyKit\Channels;

use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

class RoomChannel
{
    /**
     * Authenticate the player's access to the room channel.
     *
     * @return array<string, mixed>|false
     */
    public function join(Player $player, string $roomCode): array|false
    {
        $room = Room::where('code', $roomCode)->first();

        if (! $room) {
            return false;
        }

        $roomPlayer = $room->players()->where('player_id', $player->id)->first();

        if (! $roomPlayer) {
            return false;
        }

        return [
            'id' => $player->id,
            'name' => $player->display_name,
            'is_host' => $roomPlayer->pivot->is_host,
        ];
    }
}
```

## Broadcast Event Pattern

```php
namespace LloydieG\LaravelLobbyKit\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

class PlayerJoined implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Room $room,
        public Player $player,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('lobby-kit.room.' . $this->room->code),
        ];
    }

    public function broadcastAs(): string
    {
        return 'lobby-kit.player-joined';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'player_id' => $this->player->id,
            'display_name' => $this->player->display_name,
        ];
    }
}
```

## Event Naming Convention

All events use dot-notation kebab-case with `lobby-kit.` prefix:
- `lobby-kit.player-joined`
- `lobby-kit.player-left`
- `lobby-kit.player-reconnected`
- `lobby-kit.round-started`
- `lobby-kit.round-finished`
- `lobby-kit.game-finished`
- `lobby-kit.player-kicked`
- `lobby-kit.settings-changed`

## Channel Route Registration

The service provider registers the channel auth route:

```php
// In LaravelLobbyKitServiceProvider boot():
Broadcast::channel('lobby-kit.room.{roomCode}', RoomChannel::class);
```

## Presence Channel Sync (is_connected)

When Reverb fires join/leave webhooks on the presence channel, update `room_players.is_connected`:

```php
// Listener for Illuminate\Broadcasting\Events\PresenceChannelJoined
// Listener for Illuminate\Broadcasting\Events\PresenceChannelLeft
```

## Testing Broadcast Events

```php
use Illuminate\Support\Facades\Event;
use LloydieG\LaravelLobbyKit\Events\PlayerJoined;

it('broadcasts PlayerJoined when a player joins a room', function () {
    Event::fake([PlayerJoined::class]);

    // ... action that triggers join ...

    Event::assertDispatched(PlayerJoined::class, function ($event) use ($room, $player) {
        return $event->room->id === $room->id
            && $event->player->id === $player->id;
    });
});
```

## Rules

- ❌ NEVER broadcast from inside a model (use events + listeners)
- ❌ NEVER use private channels — always presence (we need member lists)
- ✅ ALWAYS include `broadcastAs()` with the `lobby-kit.` prefix
- ✅ ALWAYS include `broadcastWith()` to control payload shape
- ✅ Events MUST be serializable (use model IDs, not closures)


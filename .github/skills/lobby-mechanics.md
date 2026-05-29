# Skill: Lobby Mechanics & Actions

Activate this skill when working on room creation, joining, leaving, kicking, reconnection, or host controls.

## Action Class Pattern

Every lobby operation is a single-responsibility Action class in `src/Actions/`:

```php
namespace LloydieG\LaravelLobbyKit\Actions;

use LloydieG\LaravelLobbyKit\Contracts\RoomManager;
use LloydieG\LaravelLobbyKit\Events\PlayerJoined;
use LloydieG\LaravelLobbyKit\Exceptions\RoomFullException;
use LloydieG\LaravelLobbyKit\Exceptions\RoomNotFoundException;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

class JoinRoom
{
    public function __construct(
        private RoomManager $roomManager,
    ) {}

    /**
     * @throws RoomNotFoundException
     * @throws RoomFullException
     */
    public function execute(string $code, Player $player): Room
    {
        $room = Room::where('code', strtoupper($code))->firstOrFail();

        if ($room->isFull()) {
            throw new RoomFullException($room);
        }

        $this->roomManager->addPlayer($room, $player);

        event(new PlayerJoined($room, $player));

        return $room;
    }
}
```

## Room Code Generation

- Codes are uppercase alphanumeric, excluding confusing characters (0/O, 1/I/L)
- Default length: 4 characters (configurable via `lobby-kit.room_code_length`)
- Generated in `src/Support/RoomCodeGenerator.php`
- Must be unique — retry on collision

```php
namespace LloydieG\LaravelLobbyKit\Support;

use LloydieG\LaravelLobbyKit\Models\Room;

class RoomCodeGenerator
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function generate(): string
    {
        $length = config('lobby-kit.room_code_length', 4);

        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Room::where('code', $code)->exists());

        return $code;
    }
}
```

## Player Resolution (Cookie Token)

Players are identified by a secure random token stored in a cookie:

```php
namespace LloydieG\LaravelLobbyKit\Support;

use Illuminate\Http\Request;
use LloydieG\LaravelLobbyKit\Models\Player;

class CookieTokenManager
{
    public function resolvePlayer(Request $request): ?Player
    {
        $token = $request->cookie(config('lobby-kit.cookie_name', 'lobby_kit_player'));

        if (! $token) {
            return null;
        }

        return Player::where('token', $token)->first();
    }

    public function createToken(): string
    {
        return bin2hex(random_bytes(32));
    }
}
```

## Reconnection Flow

1. Player's browser loses connection (tab close, network drop)
2. Presence channel fires leave → `is_connected = false`
3. Player returns, cookie still has token → `CookieTokenManager::resolvePlayer()` finds them
4. Player re-authenticates on presence channel → `is_connected = true`
5. `PlayerReconnected` event fires (distinct from `PlayerJoined`)

Key: **the player is never removed from `room_players`** on disconnect — only `is_connected` flips.

## Host Controls

- Only the host can: kick players, start game, change settings
- Host is the `room_players` row where `is_host = true`
- If host disconnects for > config timeout, host can be reassigned (configurable)

## Room Lifecycle States

```php
enum RoomStatus: string
{
    case Waiting = 'waiting';    // Lobby open, accepting joins
    case Playing = 'playing';    // Game in progress
    case Finished = 'finished';  // Game over, showing results
}
```

## Exceptions

All lobby exceptions extend a base `LobbyKitException`:

- `RoomNotFoundException` — code doesn't match any room
- `RoomFullException` — room at max_players capacity
- `NotHostException` — non-host tried a host-only action
- `PlayerNotInRoomException` — action on a player not in this room
- `GameAlreadyStartedException` — tried to join/modify after game started

## EnsureGuestPlayer Middleware

```php
namespace LloydieG\LaravelLobbyKit\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use LloydieG\LaravelLobbyKit\Support\CookieTokenManager;
use LloydieG\LaravelLobbyKit\Models\Player;

class EnsureGuestPlayer
{
    public function __construct(private CookieTokenManager $tokenManager) {}

    public function handle(Request $request, Closure $next)
    {
        $player = $this->tokenManager->resolvePlayer($request);

        if (! $player) {
            $token = $this->tokenManager->createToken();
            $player = Player::create(['token' => $token]);

            // Attach cookie to response
            return $next($request)->withCookie(
                cookie()->forever(config('lobby-kit.cookie_name', 'lobby_kit_player'), $token)
            );
        }

        // Bind resolved player to the request for downstream use
        $request->attributes->set('lobby_kit_player', $player);

        return $next($request);
    }
}
```

## Testing Actions

```php
use LloydieG\LaravelLobbyKit\Actions\JoinRoom;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\Exceptions\RoomFullException;

it('allows a player to join a room by code', function () {
    $room = Room::factory()->create(['code' => 'ABCD']);
    $player = Player::factory()->create();

    $result = app(JoinRoom::class)->execute('ABCD', $player);

    expect($result->id)->toBe($room->id);
    expect($room->players)->toHaveCount(1);
});

it('throws RoomFullException when room is at capacity', function () {
    $room = Room::factory()->full()->create(); // factory state with max players
    $player = Player::factory()->create();

    app(JoinRoom::class)->execute($room->code, $player);
})->throws(RoomFullException::class);
```


# Laravel Lobby Kit — Agent Instructions

## Project Identity

This is `laravel-lobby-kit`, an open-source Laravel package (not a full Laravel app). It provides infrastructure for building Gartic Phone-style room-code party games. The package handles lobbies, players, real-time presence, and game lifecycle — individual game logic is the responsibility of the consuming application.

## Development Environment

- **This is a package, not a Laravel app.** There is no `artisan` binary at root.
- Use `php vendor/bin/testbench` as the artisan replacement (e.g., `php vendor/bin/testbench migrate`).
- Use `composer serve` to boot the workbench app for browser testing.
- Run `composer test` for Pest tests, `composer analyse` for PHPStan, `composer format` for Pint.
- The workbench app lives under `workbench/` — routes, views, migrations for **manual testing only**.
- Package source lives in `src/`, config in `config/`, migrations in `database/migrations/`.

## Architecture Principles (NON-NEGOTIABLE)

1. **Contracts first.** Every major subsystem (GameEngine, RoomManager, PlayerResolver) MUST have an interface in `src/Contracts/`. Concrete implementations bind to these in the service provider.
2. **No god classes.** If a class exceeds ~150 lines, it should be broken into smaller collaborators.
3. **Thin controllers/Livewire components.** Business logic belongs in dedicated Action classes or service classes, not in components.
4. **State machines for lifecycle.** Use `spatie/laravel-model-states` for Room status transitions. Explicit state transitions with guard logic, not raw string updates.
5. **Explicit over magic.** Prefer method injection and constructor injection over global helpers. The `LobbyKit` facade is acceptable for the public API surface only.
6. **Events for side effects.** Use Laravel events/listeners for anything that reacts to state changes (e.g., PlayerJoined triggers presence broadcast). Never couple broadcast logic directly into models or actions.
7. **Configuration over convention for consumers.** Anything a consuming app might want to customise (table names, route prefix, cookie name, max players) goes in `config/lobby-kit.php`.
8. **Developer experience is paramount.** Every API should read like English. Exceptions should have helpful messages. Zero-config happy paths wherever possible.

## Package Namespace & Structure

```
src/
├── Contracts/           # Interfaces: GameEngine, RoomManager, PlayerResolver
├── Models/              # Eloquent: Player, Room, RoomPlayer, GameRound, GameRoundTurn
├── States/              # spatie/laravel-model-states: RoomState, Waiting, Playing, Finished
├── Actions/             # Single-responsibility: CreateRoom, JoinRoom, ResolvePlayer, GenerateRoomCode
├── Events/              # Broadcast events: PlayerJoined, PlayerLeft, RoundStarted, etc.
├── Channels/            # Presence channel classes
├── Http/
│   ├── Middleware/       # EnsureGuestPlayer
│   └── Controllers/     # Only if package exposes routes (minimal)
├── Livewire/            # Base components: Lobby, Scoreboard
├── Facades/             # LaravelLobbyKit facade
├── Support/             # Helpers: RoomCodeGenerator, CookieTokenManager
├── Exceptions/          # Package-specific exceptions
├── LaravelLobbyKit.php           # Facade root / manager class
└── LaravelLobbyKitServiceProvider.php
```

## Naming Conventions

- Models: singular PascalCase (`Room`, `Player`, `RoomPlayer`)
- Actions: verb-noun PascalCase (`CreateRoom`, `JoinRoom`, `KickPlayer`)
- Events: past-tense PascalCase (`PlayerJoined`, `RoundStarted`, `GameFinished`)
- Contracts: PascalCase with no `Interface` suffix (`GameEngine`, not `GameEngineInterface`)
- Config keys: snake_case (`lobby-kit.max_players`, `lobby-kit.room_code_length`)
- Database tables: prefixed with `lobby_kit_` (configurable)

## Testing Standards

- **Every public method** on Actions, Models, and the Facade MUST have at least one test.
- Use Pest (not PHPUnit directly). Group tests by domain: `tests/Feature/`, `tests/Unit/`.
- Feature tests use `RefreshDatabase` and the package's migrations.
- Use factories (in `database/factories/`) for all model creation in tests.
- Test file naming: `tests/Feature/CreateRoomTest.php`, `tests/Unit/RoomCodeGeneratorTest.php`.
- Broadcast events: use `Event::fake()` and assert dispatched.
- Livewire components: use `Livewire::test()`.

## Migration Conventions

- All migrations are stubs (`.php.stub`) published by the service provider.
- Table names reference config: `config('lobby-kit.table_prefix', 'lobby_kit_')`.
- Always include `$table->timestamps()` and soft deletes where logical.
- Foreign keys reference the configurable table names.

## Real-time / Broadcasting

- The package uses Laravel Reverb for WebSocket transport.
- Presence channels for rooms: `presence-lobby-kit.room.{code}`.
- Channel auth is handled by the package's route registration.
- Events implement `ShouldBroadcast` and use the `broadcastOn()` method pointing to the room's presence channel.

## What NOT to do

- ❌ Do NOT create routes that bypass middleware.
- ❌ Do NOT use `DB::` facade directly — always go through Eloquent models.
- ❌ Do NOT put game-specific logic in this package — it provides the engine contract, not implementations.
- ❌ Do NOT hardcode table names — always use config.
- ❌ Do NOT store secrets or API keys in config — this package has no external API dependencies.
- ❌ Do NOT modify files in `vendor/` — ever.
- ❌ Do NOT create new top-level directories without checking this document first.

## Workflow Reminders

- After creating a new model, create its factory immediately.
- After creating a new action, write the test immediately.
- After adding a new config key, document it in `config/lobby-kit.php` with a comment.
- After adding a new event, register it in the service provider's event discovery or boot method.
- Run `composer test` after every meaningful change.
- Run `composer analyse` before considering any feature complete.




# General Instructions for Laravel Lobby Kit

applyTo: "**/*.php"

## Project Identity

This is `laravel-lobby-kit`, an open-source Laravel **package** (not a full Laravel app). It provides infrastructure for building Gartic Phone-style room-code party games. The package handles lobbies, players, real-time presence, and game lifecycle — individual game logic is the responsibility of the consuming application.

## Development Environment (CRITICAL)

- **This is a package, not a Laravel app.** There is NO `artisan` binary at root.
- Use `php vendor/bin/testbench` as the artisan replacement for ALL artisan commands.
- Use `composer serve` to boot the workbench app for browser testing.
- Run `composer test` for Pest tests, `composer analyse` for PHPStan, `composer format` for Pint.
- The workbench app lives under `workbench/` — routes, views, migrations for **manual testing only**.
- Package source lives in `src/`, config in `config/`, migrations in `database/migrations/`.

## Architecture Principles (NON-NEGOTIABLE)

1. **Contracts first.** Every major subsystem (GameEngine, RoomManager, PlayerResolver) MUST have an interface in `src/Contracts/`. Concrete implementations bind to these in the service provider.
2. **No god classes.** If a class exceeds ~150 lines, break it into smaller collaborators.
3. **Thin controllers/Livewire components.** Business logic belongs in Action classes, not components.
4. **State machines for lifecycle.** Use `spatie/laravel-model-states` for Room status transitions (Waiting → Playing → Finished). Explicit state transitions with guard logic, not raw string updates.
5. **Explicit over magic.** Prefer method injection and constructor injection. The `LobbyKit` facade is for the public API surface only.
6. **Events for side effects.** Use Laravel events/listeners for state change reactions. Never couple broadcast logic directly into models or actions.
7. **Configuration over convention for consumers.** Customisable options go in `config/lobby-kit.php`.

## Developer Experience (DX) — PARAMOUNT

This package must feel **delightful** to use. Every API decision should be evaluated against:

### For the package consumer (game developers):
- Zero-config happy path: install, publish migrations, migrate, and a working lobby appears.
- Declarative, fluent API: `LobbyKit::createRoom()`, `LobbyKit::joinRoom('ABCD')` — reads like English.
- Rich exceptions with helpful messages (not generic 500s).
- Publishable views that work out of the box but are easily overrideable.
- Clear separation: the package handles the "boring" lobby infrastructure so developers focus on fun game logic.

### For the package maintainer (you):
- Test everything. If it's not tested, it doesn't exist.
- Small, focused classes. Easy to understand 6 months later.
- PHPStan level 5+. Catch type bugs before runtime.
- State machines make impossible states impossible.
- Skills files document patterns so AI agents produce consistent code.

## Package Namespace & Structure

```
src/
├── Contracts/           # Interfaces: GameEngine, RoomManager, PlayerResolver
├── Models/              # Eloquent: Player, Room, RoomPlayer, GameRound, GameRoundTurn
├── States/              # spatie/laravel-model-states: RoomState, Waiting, Playing, Finished
├── Actions/             # Single-responsibility: CreateRoom, JoinRoom, ResolvePlayer
├── Events/              # Broadcast events: PlayerJoined, PlayerLeft, RoundStarted
├── Channels/            # Presence channel classes
├── Http/
│   ├── Middleware/       # EnsureGuestPlayer
│   └── Controllers/     # Only if package exposes routes (minimal)
├── Livewire/            # Base components: Lobby, Scoreboard
├── Facades/             # LaravelLobbyKit facade
├── Support/             # Helpers: RoomCodeGenerator, CookieTokenManager
├── Exceptions/          # Package-specific exceptions (helpful messages!)
├── LaravelLobbyKit.php           # Facade root / manager class
└── LaravelLobbyKitServiceProvider.php
```

## State Machines (spatie/laravel-model-states)

Room status is managed via state classes, NOT raw enum strings:

```php
// src/States/RoomState.php — abstract base
// src/States/Waiting.php — accepts joins, host can start
// src/States/Playing.php — game in progress, rejects new joins (unless allow_late_join)
// src/States/Finished.php — game over, showing results
```

Transitions are explicit and guarded:
```php
$room->state->transitionTo(Playing::class); // Guarded: requires min_players met
```

## Naming Conventions

- Models: singular PascalCase (`Room`, `Player`, `RoomPlayer`)
- Actions: verb-noun PascalCase (`CreateRoom`, `JoinRoom`, `KickPlayer`)
- Events: past-tense PascalCase (`PlayerJoined`, `RoundStarted`, `GameFinished`)
- States: adjective/noun PascalCase (`Waiting`, `Playing`, `Finished`)
- Contracts: PascalCase, no `Interface` suffix (`GameEngine`, not `GameEngineInterface`)
- Config keys: snake_case (`lobby-kit.max_players`, `lobby-kit.room_code_length`)
- Database tables: prefixed with `lobby_kit_` (configurable)

## Testing Standards

- **Every public method** on Actions, Models, and the Facade MUST have at least one test.
- Use Pest. Group tests: `tests/Feature/`, `tests/Unit/`.
- Feature tests use `RefreshDatabase`.
- Use factories for all model creation.
- Broadcast events: `Event::fake()` + `Event::assertDispatched()`.
- State transitions: test both valid transitions AND rejected invalid ones.
- Livewire: `Livewire::test()`.

## What NOT to do

- ❌ Do NOT use `DB::` facade directly
- ❌ Do NOT put game-specific logic in this package
- ❌ Do NOT hardcode table names
- ❌ Do NOT set room status with raw string assignment (`$room->status = 'playing'`) — use state transitions
- ❌ Do NOT skip tests
- ❌ Do NOT use `dd()`, `dump()`, or `ray()` in committed code
- ❌ Do NOT modify files in `vendor/`

## Quality Gates

```bash
composer test        # All tests pass
composer analyse     # PHPStan passes
composer format      # Pint formatting clean
```


# Laravel Lobby Kit — Package Development Agent Rules

## Critical Context

You are working on a **Laravel package** (not an app). The following constraints apply ALWAYS:

- There is NO `artisan` at root. Use `php vendor/bin/testbench` for ALL artisan commands.
- `composer serve` boots the workbench for browser testing.
- `composer test` runs Pest. `composer analyse` runs PHPStan. `composer format` runs Pint.
- The MCP server uses `vendor/bin/testbench boost:mcp`, not `artisan boost:mcp`.

## Package Architecture (Read Before Every Task)

```
src/
├── Contracts/        → Interfaces (GameEngine, RoomManager, PlayerResolver)
├── Models/           → Eloquent models (Room, Player, RoomPlayer, GameRound, GameRoundTurn)
├── States/           → spatie/laravel-model-states (Waiting, Playing, Finished)
├── Actions/          → Single-responsibility classes (CreateRoom, JoinRoom, KickPlayer)
├── Events/           → Broadcast events (PlayerJoined, PlayerLeft, RoundStarted)
├── Channels/         → Presence channel auth classes
├── Http/Middleware/  → EnsureGuestPlayer
├── Livewire/         → Base components (Lobby, Scoreboard)
├── Support/          → RoomCodeGenerator, CookieTokenManager
├── Exceptions/       → Package exceptions (with helpful error messages!)
├── Facades/          → LaravelLobbyKit
└── LaravelLobbyKitServiceProvider.php
```

## Developer Experience (DX) — Core Philosophy

Every decision in this package is evaluated against DX:

**For consumers (game developers installing this package):**
- Zero-config happy path: install → publish → migrate → working lobby
- Declarative fluent API: `LobbyKit::createRoom()` reads like English
- Helpful exceptions with actionable messages (not generic 500s)
- Publishable views that work out of the box, easy to override
- State machines make the API self-documenting: `$room->state->canJoin()`

**For the maintainer (you, developing this package):**
- Small focused classes. Easy to understand 6 months from now.
- State machines make impossible states impossible.
- Full test coverage means safe refactoring.
- Skills files ensure AI agents produce consistent, idiomatic code.

## State Machines (spatie/laravel-model-states)

Room lifecycle is managed via explicit state classes — NEVER raw string assignment:

```php
// ✅ Correct — guarded transition with precondition enforcement
$room->state->transitionTo(Playing::class);

// ❌ WRONG — never do this
$room->update(['state' => 'playing']);
```

States: `Waiting` → `Playing` → `Finished` (with `Finished` → `Waiting` for rematch).
Each state exposes behaviour: `$room->state->canJoin()`, `$room->state->canStart()`.
Transitions enforce guards (min players, host connected, etc.).

## Mandatory Patterns

| Pattern | Rule |
|---------|------|
| New subsystem | Create interface in `Contracts/` FIRST, then implementation |
| New model | Create factory in `database/factories/` IMMEDIATELY |
| New action | Write test in `tests/Feature/` IMMEDIATELY |
| New event | Must implement `ShouldBroadcast`, use presence channel |
| New config | Add to `config/lobby-kit.php` with PHPDoc comment |
| New state | Create in `src/States/`, register transition in `RoomState::config()` |
| Table names | ALWAYS use `config('lobby-kit.table_prefix')` — never hardcode |
| Room status | ALWAYS use state transitions — never raw string updates |
| Business logic | NEVER in Livewire components or controllers — use Actions |

## Testing Requirements

- Pest only (no raw PHPUnit)
- `tests/Feature/` for integration, `tests/Unit/` for isolated logic
- Use `RefreshDatabase` trait in feature tests
- Use model factories — never `Model::create()` in tests
- Assert events with `Event::fake()` + `Event::assertDispatched()`
- Assert Livewire with `Livewire::test()`
- Run `composer test` after every change

## Quality Gates (Run Before Presenting Work as Done)

```bash
composer test        # All tests pass
composer analyse     # PHPStan passes (level 5+)
composer format      # Pint formatting clean
```

## Consumer-Facing API Design

The package consumer should experience this:

```php
// Install: composer require lloydieg/laravel-lobby-kit
// Publish: php artisan vendor:publish --tag=lobby-kit-migrations
// Migrate: php artisan migrate

// In their Livewire component or controller:
$room = LobbyKit::createRoom(hostPlayer: $player);
$room = LobbyKit::joinRoom(code: 'ABCD', player: $player);
LobbyKit::kick(room: $room, player: $target);
LobbyKit::startGame(room: $room, engine: new MyGameEngine());
```

## Broadcasting Contract

- Channel format: `presence-lobby-kit.room.{roomCode}`
- Auth: package registers channel auth route automatically
- Events broadcastAs: `lobby-kit.player-joined`, `lobby-kit.round-started`, etc.

## What NEVER to Do

- ❌ Put game rules in this package (only contracts/base classes)
- ❌ Use `DB::` directly
- ❌ Hardcode table names
- ❌ Skip creating tests for new features
- ❌ Couple broadcast logic into models
- ❌ Create "god" classes over 150 lines
- ❌ Use `dd()`, `dump()`, or `ray()` in committed code
- ❌ Set room state with raw string (`$room->state = 'playing'`) — use transitions
- ❌ Throw generic exceptions — always use package-specific exceptions with helpful messages

---

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.4

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

</laravel-boost-guidelines>

# Laravel Lobby Kit

[![Latest Version on Packagist](https://img.shields.io/packagist/v/lloydieg/laravel-lobby-kit.svg?style=flat-square)](https://packagist.org/packages/lloydieg/laravel-lobby-kit)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/lloydieg/laravel-lobby-kit/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/lloydieg/laravel-lobby-kit/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/lloydieg/laravel-lobby-kit/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/lloydieg/laravel-lobby-kit/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/lloydieg/laravel-lobby-kit.svg?style=flat-square)](https://packagist.org/packages/lloydieg/laravel-lobby-kit)

`laravel-lobby-kit` is a Laravel package for building real-time room-code party games.

It provides reusable lobby infrastructure (rooms, players, presence, game lifecycle, round progression, reconnect behavior, and cleanup), while your application owns the game-specific UX, prompts, art direction, and game rules.

If you are starting your first full game app, read: [`FIRST_GAME_PLAYBOOK.md`](FIRST_GAME_PLAYBOOK.md).

## Installation

Install the package:

```bash
composer require lloydieg/laravel-lobby-kit
```

Publish config/migrations/views and migrate:

```bash
php artisan vendor:publish --tag="laravel-lobby-kit-config"
php artisan vendor:publish --tag="laravel-lobby-kit-migrations"
php artisan vendor:publish --tag="laravel-lobby-kit-views"
php artisan migrate
```

## Basic usage

Create and join rooms through the facade:

```php
use LloydieG\LaravelLobbyKit\Facades\LaravelLobbyKit as LobbyKit;

$room = LobbyKit::createRoom($hostPlayer);
$room = LobbyKit::joinRoom('ABCD', $player);
LobbyKit::leaveRoom($room, $player);
LobbyKit::kick($room, $targetPlayer, $hostPlayer);
```

Start rounds with your `GameEngine` implementation:

```php
use App\Games\WouldYouRatherEngine;

$engine = new WouldYouRatherEngine;
$round = LobbyKit::startGame($room, $engine, $hostPlayer);

if ($round !== null) {
	// Round 1 started immediately.
}
```

## Important config

After publishing `config/lobby-kit.php`, verify these keys for your app:

- `table_prefix`
- `max_players`
- `route_prefix`
- `route_middleware`
- `channel_prefix`
- `allow_late_join`
- `default_round_timer_seconds`
- `cleanup_retention_hours`
- `cleanup_schedule_time`

## Scheduled cleanup

The package registers `lobby-kit:cleanup-old-games` and schedules it daily at `02:00` by default.

Make sure your app's scheduler is running in production (cron + `php artisan schedule:run` or Laravel Cloud scheduler).

You can also run cleanup manually:

```bash
php artisan lobby-kit:cleanup-old-games
```

Optional retention override:

```bash
php artisan lobby-kit:cleanup-old-games --hours=24
```

## Publishing this package (so apps can `composer require` it)

1. Push package code to GitHub/GitLab.
2. Create the package on Packagist once (import repo).
3. Tag releases using semver.

```bash
git tag v0.1.0
git push origin v0.1.0
```

4. In your game app:

```bash
composer require lloydieg/laravel-lobby-kit:^0.1
```

For private or not-yet-published packages, use a Composer VCS/path repository. The full flow is documented in [`FIRST_GAME_PLAYBOOK.md`](FIRST_GAME_PLAYBOOK.md).

## First full game migration plan

Use [`FIRST_GAME_PLAYBOOK.md`](FIRST_GAME_PLAYBOOK.md) for a practical, step-by-step plan to:

- create a fresh Laravel game repo,
- install/configure this package,
- move the workbench WYR scaffolding into app-owned code,
- and deploy to cloud.

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Lloyd G](https://github.com/lloydieG)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

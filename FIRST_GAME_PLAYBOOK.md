# First Game Playbook

This guide helps you create a fresh Laravel app, install `laravel-lobby-kit`, migrate the current would-you-rather prototype into app-owned code, and deploy.

## 1) Create a fresh Laravel app

```bash
composer create-project laravel/laravel wyr-game
cd wyr-game
```

## 2) Require the package

If this package is published on Packagist:

```bash
composer require lloydieg/laravel-lobby-kit
```

If it is not published yet, use one of these temporary options.

### Option A: VCS repository (private/public Git)

In your app `composer.json`:

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "git@github.com:your-org/laravel-lobby-kit.git"
    }
  ]
}
```

Then:

```bash
composer require lloydieg/laravel-lobby-kit:dev-main
```

### Option B: Local path repository (same machine)

In your app `composer.json`:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "../laravel-lobby-kit",
      "options": {
        "symlink": true
      }
    }
  ]
}
```

Then:

```bash
composer require lloydieg/laravel-lobby-kit:@dev
```

## 3) Publish assets and migrate

```bash
php artisan vendor:publish --tag="laravel-lobby-kit-config"
php artisan vendor:publish --tag="laravel-lobby-kit-migrations"
php artisan vendor:publish --tag="laravel-lobby-kit-views"
php artisan migrate
```

## 4) Configure the package

Review `config/lobby-kit.php` and set at minimum:

- `table_prefix`
- `max_players`
- `route_prefix`
- `route_middleware`
- `channel_prefix`
- `allow_late_join`
- `default_round_timer_seconds`
- `cleanup_retention_hours`
- `cleanup_schedule_time`

## 5) Enable realtime transport in the new app

Use your chosen broadcasting setup (Reverb/Pusher/Ably/etc). Ensure:

- broadcasting driver is configured,
- auth routes/middleware are active,
- frontend subscribes to package presence channel names.

## 6) Run the scheduler in all environments

The package schedules stale-session cleanup daily (default `02:00`) and exposes manual cleanup:

```bash
php artisan lobby-kit:cleanup-old-games
```

Production must run the scheduler.

## 7) Move WYR prototype from package workbench into app code

Treat `workbench/` as reference, not production code. Move concepts, not files verbatim.

Recommended migration order:

1. Create app domain classes for your game (`App/Games/WouldYouRather/...`).
2. Implement your app `GameEngine` class there.
3. Move prompt collection UX into app Livewire/Inertia/Vue components.
4. Recreate event listeners in app frontend for lobby sync.
5. Add app-specific tests for your UX + engine + edge cases.

Keep package usage at the boundaries (room/player lifecycle, actions, events).

## 8) Reliability checklist for poor connections

- Reconnect flow: leave mid-round -> rejoin -> submit still allowed.
- Presence updates reflect temporary disconnects.
- Timer/round progression remains server-authoritative.
- Browser refresh while in-game recovers state cleanly.
- Cleanup retention is long enough to avoid deleting active sessions.

## 9) Deployment sequence (Laravel Cloud or equivalent)

1. Deploy app code.
2. Run migrations.
3. Verify scheduler is active.
4. Verify websocket/broadcast transport.
5. Smoke-test two-browser gameplay.

## 10) Publishing this package properly (long-term)

1. Push package repo to Git provider.
2. Import package in Packagist.
3. Create semver tags for releases.

```bash
git tag v0.1.0
git push origin v0.1.0
```

4. Require tagged versions in game app:

```bash
composer require lloydieg/laravel-lobby-kit:^0.1
```

## 11) Agent handoff for your next chat session

When starting the new app's AI chat session, include:

- your app stack choices (Livewire/Inertia/etc),
- a link to this package README/playbook,
- your desired MVP scope,
- your UX constraints (mobile-first, accessibility, reconnect behavior),
- deployment target and timeline.

This gives the next session enough context to implement quickly and correctly.


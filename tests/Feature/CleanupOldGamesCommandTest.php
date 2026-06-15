<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

uses(RefreshDatabase::class);

it('deletes stale lobby sessions using the configured retention window', function () {
    config()->set('lobby-kit.cleanup_retention_hours', 24);

    $host = Player::factory()->create();

    $staleRoom = Room::factory()->create([
        'host_player_id' => $host->id,
        'updated_at' => now()->subHours(30),
    ]);

    $freshRoom = Room::factory()->create([
        'host_player_id' => $host->id,
        'updated_at' => now()->subHours(2),
    ]);

    $this->artisan('lobby-kit:cleanup-old-games')
        ->expectsOutputToContain('Deleted 1 stale lobby session')
        ->assertSuccessful();

    expect(Room::query()->whereKey($staleRoom->id)->exists())->toBeFalse()
        ->and(Room::query()->whereKey($freshRoom->id)->exists())->toBeTrue();
});

it('registers daily cleanup scheduling at the configured time', function () {
    config()->set('lobby-kit.cleanup_schedule_time', '02:00');

    /** @var Schedule $schedule */
    $schedule = app(Schedule::class);

    $matchingEvent = collect($schedule->events())->first(function ($event): bool {
        return str_contains($event->command ?? '', 'lobby-kit:cleanup-old-games');
    });

    expect($matchingEvent)->not->toBeNull()
        ->and($matchingEvent->expression)->toBe('0 2 * * *');
});

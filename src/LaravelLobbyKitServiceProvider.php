<?php

namespace LloydieG\LaravelLobbyKit;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use LloydieG\LaravelLobbyKit\Channels\RoomChannel;
use LloydieG\LaravelLobbyKit\Commands\CleanupOldGamesCommand;
use LloydieG\LaravelLobbyKit\Commands\LaravelLobbyKitCommand;
use LloydieG\LaravelLobbyKit\Contracts\PlayerResolver;
use LloydieG\LaravelLobbyKit\Contracts\RoomManager;
use LloydieG\LaravelLobbyKit\Http\Middleware\EnsureGuestPlayer;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Support\ChannelNames;
use LloydieG\LaravelLobbyKit\Support\CookieTokenManager;
use LloydieG\LaravelLobbyKit\Support\DefaultRoomManager;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class LaravelLobbyKitServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-lobby-kit')
            ->hasConfigFile('lobby-kit')
            ->hasViews()
            ->hasMigrations([
                'create_lobby_kit_players_table',
                'create_lobby_kit_rooms_table',
                'create_lobby_kit_room_players_table',
                'create_lobby_kit_game_rounds_table',
                'create_lobby_kit_game_round_turns_table',
            ])
            ->runsMigrations()
            ->hasCommands([
                LaravelLobbyKitCommand::class,
                CleanupOldGamesCommand::class,
            ]);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(RoomManager::class, DefaultRoomManager::class);
        $this->app->singleton(PlayerResolver::class, CookieTokenManager::class);
        $this->app->singleton(CookieTokenManager::class);

        $this->app->singleton(LaravelLobbyKit::class);
    }

    public function packageBooted(): void
    {
        $this->app->booted(function (): void {
            if (! $this->app->runningInConsole()) {
                return;
            }

            $this->app->make(Schedule::class)
                ->command('lobby-kit:cleanup-old-games')
                ->dailyAt((string) config('lobby-kit.cleanup_schedule_time', '02:00'))
                ->withoutOverlapping();
        });

        $broadcastMiddleware = array_values(array_unique([
            ...config('lobby-kit.route_middleware', ['web']),
            EnsureGuestPlayer::class,
        ]));

        Broadcast::routes([
            'middleware' => $broadcastMiddleware,
        ]);

        Broadcast::resolveAuthenticatedUserUsing(function (Request $request): ?Player {
            $resolvedPlayer = app(CookieTokenManager::class)->resolve($request);

            if ($resolvedPlayer instanceof Player) {
                return $resolvedPlayer;
            }

            $requestPlayer = $request->attributes->get('lobby_kit_player');

            return $requestPlayer instanceof Player ? $requestPlayer : null;
        });

        $channelPrefix = ChannelNames::roomPrefix();

        Broadcast::channel("{$channelPrefix}.{roomCode}", function (Player $player, string $roomCode): array|false {
            return app(RoomChannel::class)->join($player, $roomCode);
        });
    }
}

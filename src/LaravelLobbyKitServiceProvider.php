<?php

namespace LloydieG\LaravelLobbyKit;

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
            ]);
    }
}

<?php

namespace LloydieG\LaravelLobbyKit;

use LloydieG\LaravelLobbyKit\Commands\LaravelLobbyKitCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class LaravelLobbyKitServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('laravel-lobby-kit')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigration('create_laravel_lobby_kit_table')
            ->hasCommand(LaravelLobbyKitCommand::class);
    }
}

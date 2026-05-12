<?php

namespace LloydieG\LaravelLobbyKit;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use LloydieG\LaravelLobbyKit\Commands\LaravelLobbyKitCommand;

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

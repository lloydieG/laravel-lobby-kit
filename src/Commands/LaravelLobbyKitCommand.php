<?php

namespace LloydieG\LaravelLobbyKit\Commands;

use Illuminate\Console\Command;

class LaravelLobbyKitCommand extends Command
{
    public $signature = 'lobby-kit:install
                        {--migrations : Publish the package migrations}
                        {--config : Publish the package config}
                        {--force : Overwrite existing published files}';

    public $description = 'Install Laravel Lobby Kit — publish config and migrations';

    public function handle(): int
    {
        $this->info('Installing Laravel Lobby Kit...');

        $publishMigrations = $this->option('migrations') || $this->confirm('Publish migrations?', true);
        $publishConfig = $this->option('config') || $this->confirm('Publish config?', true);
        $force = $this->option('force');

        if ($publishMigrations) {
            $this->call('vendor:publish', array_filter([
                '--tag' => 'laravel-lobby-kit-migrations',
                '--force' => $force ?: null,
            ]));
        }

        if ($publishConfig) {
            $this->call('vendor:publish', array_filter([
                '--tag' => 'laravel-lobby-kit-config',
                '--force' => $force ?: null,
            ]));
        }

        $this->info('Laravel Lobby Kit installed successfully.');
        $this->line('  → Run <comment>php artisan migrate</comment> to create the package tables.');
        $this->line('  → See <comment>config/lobby-kit.php</comment> for customisation options.');

        return self::SUCCESS;
    }
}

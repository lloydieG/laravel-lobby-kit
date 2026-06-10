<?php

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Workbench\App\Livewire\PlayRoomPanel;

class WorkbenchServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Keep workbench commands self-contained without requiring extra setup.
        config()->set('cache.default', 'array');
        config()->set('session.driver', 'array');

        if (! $this->app->runningUnitTests()) {
            $databasePath = dirname(__DIR__, 2).'/database/database.sqlite';

            if (! file_exists($databasePath)) {
                touch($databasePath);
            }

            config()->set('database.default', 'sqlite');
            config()->set('database.connections.sqlite.database', $databasePath);
        }

        if (blank(config('app.key'))) {
            config()->set('app.key', 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        }
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Livewire::component('play-room-panel', PlayRoomPanel::class);
        Livewire::component('workbench.app.livewire.play-room-panel', PlayRoomPanel::class);
    }
}

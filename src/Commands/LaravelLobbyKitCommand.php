<?php

namespace LloydieG\LaravelLobbyKit\Commands;

use Illuminate\Console\Command;

class LaravelLobbyKitCommand extends Command
{
    public $signature = 'laravel-lobby-kit';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}

<?php

namespace LloydieG\LaravelLobbyKit\Commands;

use Illuminate\Console\Command;
use LloydieG\LaravelLobbyKit\Models\Room;

class CleanupOldGamesCommand extends Command
{
    public $signature = 'lobby-kit:cleanup-old-games {--hours= : Override retention window in hours}';

    public $description = 'Delete stale lobby/game sessions older than the retention window';

    public function handle(): int
    {
        $configuredHours = (int) config('lobby-kit.cleanup_retention_hours', 168);
        $retentionHours = (int) ($this->option('hours') ?: $configuredHours);

        if ($retentionHours <= 0) {
            $this->info('Cleanup skipped: cleanup_retention_hours is disabled.');

            return self::SUCCESS;
        }

        $cutoff = now()->subHours($retentionHours);
        $query = Room::query()->where('updated_at', '<=', $cutoff);
        $deletedCount = (clone $query)->count();

        if ($deletedCount === 0) {
            $this->info("No stale lobby sessions found before {$cutoff->toDateTimeString()}.");

            return self::SUCCESS;
        }

        $query->delete();

        $this->info("Deleted {$deletedCount} stale lobby session(s). ");

        return self::SUCCESS;
    }
}

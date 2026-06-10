<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use Illuminate\Support\Facades\DB;
use LloydieG\LaravelLobbyKit\Contracts\GameEngine;
use LloydieG\LaravelLobbyKit\Events\RoundTimerElapsed;
use LloydieG\LaravelLobbyKit\Exceptions\RoundCannotBeCompletedException;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Playing;

class AdvanceExpiredRound
{
    public function __construct(
        private CompleteRound $completeRound,
    ) {}

    public function execute(Room $room, GameEngine $engine): bool
    {
        return DB::transaction(function () use ($room, $engine): bool {
            /** @var Room|null $lockedRoom */
            $lockedRoom = Room::query()->whereKey($room->id)->lockForUpdate()->first();

            if (! $lockedRoom || ! $lockedRoom->state instanceof Playing) {
                return false;
            }

            $round = $lockedRoom->gameRounds()
                ->whereNull('finished_at')
                ->latest('round_number')
                ->lockForUpdate()
                ->first();

            if (! $round || $round->ends_at === null || $round->ends_at->isFuture()) {
                return false;
            }

            try {
                event(new RoundTimerElapsed($lockedRoom, $round));
                $this->completeRound->execute($lockedRoom, $engine, $round);
            } catch (RoundCannotBeCompletedException) {
                return false;
            }

            return true;
        }, 3);
    }
}

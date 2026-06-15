<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use Illuminate\Support\Facades\DB;
use LloydieG\LaravelLobbyKit\Contracts\GameEngine;
use LloydieG\LaravelLobbyKit\Exceptions\RoundCannotBeCompletedException;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Playing;

class AdvanceSubmittedRound
{
    public function __construct(
        private CompleteRound $completeRound,
    ) {}

    /**
     * Complete the active round early when all players have already submitted.
     */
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

            if (! $round || ! $engine->isRoundOver($round)) {
                return false;
            }

            try {
                $this->completeRound->execute($lockedRoom, $engine, $round);
            } catch (RoundCannotBeCompletedException) {
                return false;
            }

            return true;
        }, 3);
    }
}

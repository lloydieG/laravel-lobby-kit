<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use Illuminate\Support\Collection;
use LloydieG\LaravelLobbyKit\Contracts\GameEngine;
use LloydieG\LaravelLobbyKit\Events\GameFinished;
use LloydieG\LaravelLobbyKit\Events\RoundFinished;
use LloydieG\LaravelLobbyKit\Events\RoundStarted;
use LloydieG\LaravelLobbyKit\Exceptions\RoundCannotBeCompletedException;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Finished;
use LloydieG\LaravelLobbyKit\States\Playing;

class CompleteRound
{
    /**
     * Process a completed round: calculate scores, then either advance to the
     * next round or transition the room to Finished and emit GameFinished.
     */
    public function execute(Room $room, GameEngine $engine, GameRound $round): void
    {
        if (! $room->state instanceof Playing) {
            throw RoundCannotBeCompletedException::roomNotPlaying($room);
        }

        if ($round->room_id !== $room->id) {
            throw RoundCannotBeCompletedException::roundDoesNotBelongToRoom($round, $room);
        }

        if ($round->finished_at !== null) {
            throw RoundCannotBeCompletedException::roundAlreadyCompleted($round);
        }

        $scores = $engine->calculateScores($round);

        $round->update(['finished_at' => now()]);

        collect($scores)->each(
            fn (int $score, int $playerId): int => $round->turns()->where('player_id', $playerId)->update(['score' => $score])
        );

        event(new RoundFinished($room, $round, $scores));

        if ($engine->isGameOver($room)) {
            $results = $engine->getFinalResults($room);
            $winnerPlayerId = (int) ($results[0]['player_id'] ?? 0);
            $settings = $this->roomSettings($room)
                ->put('final_results', $results)
                ->put('winner_player_id', $winnerPlayerId > 0 ? $winnerPlayerId : null);

            $room->update(['settings' => $settings->all()]);
            $room->state->transitionTo(Finished::class);

            event(new GameFinished($room, $results));
        } else {
            $nextRound = $engine->startRound($room, $round->round_number + 1);

            event(new RoundStarted($room, $nextRound));
        }
    }

    /** @return Collection<string, mixed> */
    private function roomSettings(Room $room): Collection
    {
        return collect(is_array($room->settings) ? $room->settings : []);
    }
}

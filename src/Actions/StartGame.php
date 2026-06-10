<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use LloydieG\LaravelLobbyKit\Contracts\GameEngine;
use LloydieG\LaravelLobbyKit\Events\RoundStarted;
use LloydieG\LaravelLobbyKit\Exceptions\GameAlreadyStartedException;
use LloydieG\LaravelLobbyKit\Exceptions\InsufficientPlayersException;
use LloydieG\LaravelLobbyKit\Exceptions\NotHostException;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Playing;

class StartGame
{
    /**
     * @throws NotHostException
     * @throws GameAlreadyStartedException
     * @throws InsufficientPlayersException
     */
    public function execute(Room $room, GameEngine $engine, Player $requestedBy): GameRound
    {
        if ($room->host_player_id !== $requestedBy->id) {
            throw NotHostException::forAction('start the game');
        }

        if (! $room->state->canStart()) {
            throw new GameAlreadyStartedException(
                "Room [{$room->code}] is not in a state that allows starting a game."
            );
        }

        $settings = $engine->defaultSettings();
        $minPlayers = $settings['minPlayers'] ?? 2;

        if ($room->players()->count() < $minPlayers) {
            throw InsufficientPlayersException::forRoom($room, $minPlayers);
        }

        $room->update(['settings' => $settings]);
        $room->state->transitionTo(Playing::class);

        $round = $engine->startRound($room, 1);

        event(new RoundStarted($room, $round));

        return $round;
    }
}

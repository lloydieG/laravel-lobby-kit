<?php

namespace LloydieG\LaravelLobbyKit\Exceptions;

use LloydieG\LaravelLobbyKit\Models\Room;

class InsufficientPlayersException extends LobbyKitException
{
    public static function forRoom(Room $room, int $minimum): self
    {
        $current = $room->players()->count();

        return new self("Room [{$room->code}] needs at least {$minimum} players to start, but only has {$current}.");
    }
}

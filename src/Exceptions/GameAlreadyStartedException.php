<?php

namespace LloydieG\LaravelLobbyKit\Exceptions;

use LloydieG\LaravelLobbyKit\Models\Room;

class GameAlreadyStartedException extends LobbyKitException
{
    public static function forRoom(Room $room): self
    {
        return new self("The game in room [{$room->code}] has already started. Wait for the current game to finish.");
    }
}

<?php

namespace LloydieG\LaravelLobbyKit\Exceptions;

use LloydieG\LaravelLobbyKit\Models\Room;

class RoomFullException extends LobbyKitException
{
    public static function forRoom(Room $room): self
    {
        return new self("Room [{$room->code}] is full ({$room->max_players} players max). Try again later or join a different room.");
    }
}

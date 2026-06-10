<?php

namespace LloydieG\LaravelLobbyKit\Exceptions;

use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

class PlayerAlreadyInRoomException extends LobbyKitException
{
    public static function forPlayerAndRoom(Player $player, Room $room): self
    {
        return new self(
            "Player [{$player->id}] is already in room [{$room->code}]."
        );
    }
}

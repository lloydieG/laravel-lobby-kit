<?php

namespace LloydieG\LaravelLobbyKit\Exceptions;

use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

class PlayerNotInRoomException extends LobbyKitException
{
    public static function forPlayerAndRoom(Player $player, Room $room): self
    {
        return new self("Player [{$player->display_name}] is not in room [{$room->code}].");
    }
}

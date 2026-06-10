<?php

namespace LloydieG\LaravelLobbyKit\Exceptions;

use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Room;

class RoundCannotBeCompletedException extends LobbyKitException
{
    public static function roomNotPlaying(Room $room): self
    {
        return new self("Room [{$room->code}] is not currently playing, so the round cannot be completed.");
    }

    public static function roundAlreadyCompleted(GameRound $round): self
    {
        return new self("Round [{$round->round_number}] has already been completed.");
    }

    public static function roundDoesNotBelongToRoom(GameRound $round, Room $room): self
    {
        return new self("Round [{$round->id}] does not belong to room [{$room->code}].");
    }
}

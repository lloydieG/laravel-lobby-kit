<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use LloydieG\LaravelLobbyKit\Contracts\RoomManager;
use LloydieG\LaravelLobbyKit\Events\PlayerLeft;
use LloydieG\LaravelLobbyKit\Exceptions\PlayerNotInRoomException;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

class LeaveRoom
{
    public function __construct(
        private RoomManager $roomManager,
    ) {}

    /**
     * @throws PlayerNotInRoomException
     */
    public function execute(Room $room, Player $player): void
    {
        if (! $room->players()->where('player_id', $player->id)->exists()) {
            throw PlayerNotInRoomException::forPlayerAndRoom($player, $room);
        }

        $this->roomManager->removePlayer($room, $player);

        event(new PlayerLeft($room, $player));
    }
}

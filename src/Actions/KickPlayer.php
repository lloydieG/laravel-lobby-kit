<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use LloydieG\LaravelLobbyKit\Contracts\RoomManager;
use LloydieG\LaravelLobbyKit\Events\PlayerKicked;
use LloydieG\LaravelLobbyKit\Exceptions\NotHostException;
use LloydieG\LaravelLobbyKit\Exceptions\PlayerNotInRoomException;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

class KickPlayer
{
    public function __construct(
        private RoomManager $roomManager,
    ) {}

    /**
     * @throws NotHostException
     * @throws PlayerNotInRoomException
     */
    public function execute(Room $room, Player $target, Player $requestedBy): void
    {
        if ($room->host_player_id !== $requestedBy->id) {
            throw NotHostException::forAction('kick players');
        }

        if (! $room->players()->where('player_id', $target->id)->exists()) {
            throw PlayerNotInRoomException::forPlayerAndRoom($target, $room);
        }

        $this->roomManager->kick($room, $target);

        event(new PlayerKicked($room, $target));
    }
}

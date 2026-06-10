<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use LloydieG\LaravelLobbyKit\Contracts\RoomManager;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

class CreateRoom
{
    public function __construct(
        private RoomManager $roomManager,
    ) {}

    public function execute(Player $hostPlayer, ?string $displayName = null): Room
    {
        return $this->roomManager->createRoom($hostPlayer, $displayName);
    }
}

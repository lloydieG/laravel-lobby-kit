<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use LloydieG\LaravelLobbyKit\Contracts\RoomManager;
use LloydieG\LaravelLobbyKit\Events\PlayerJoined;
use LloydieG\LaravelLobbyKit\Exceptions\GameAlreadyStartedException;
use LloydieG\LaravelLobbyKit\Exceptions\RoomFullException;
use LloydieG\LaravelLobbyKit\Exceptions\RoomNotFoundException;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

class JoinRoom
{
    public function __construct(
        private RoomManager $roomManager,
    ) {}

    /**
     * @throws RoomNotFoundException
     * @throws RoomFullException
     * @throws GameAlreadyStartedException
     */
    public function execute(string $code, Player $player, ?string $displayName = null): Room
    {
        $room = $this->roomManager->findByCode($code);

        if (! $room) {
            throw RoomNotFoundException::forCode($code);
        }

        $isExistingMember = $room->players()->where('player_id', $player->id)->exists();

        if (! $isExistingMember && ! $room->state->canJoin()) {
            throw GameAlreadyStartedException::forRoom($room);
        }

        if (! $isExistingMember && $this->roomManager->isFull($room)) {
            throw RoomFullException::forRoom($room);
        }

        if ($displayName && ! $player->display_name) {
            $player->update(['display_name' => $displayName]);
        }

        $this->roomManager->addPlayer($room, $player);

        event(new PlayerJoined($room, $player));

        return $room;
    }
}

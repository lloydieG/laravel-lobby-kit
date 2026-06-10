<?php

namespace LloydieG\LaravelLobbyKit\Channels;

use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

class RoomChannel
{
    /**
     * Authenticate the player's access to the room channel.
     *
     * @return array<string, mixed>|false
     */
    public function join(Player $player, string $roomCode): array|false
    {
        $room = Room::where('code', strtoupper($roomCode))->first();

        if (! $room) {
            return false;
        }

        $roomPlayer = $room->players()->where('player_id', $player->id)->first();

        if (! $roomPlayer) {
            return false;
        }

        return [
            'id' => $player->id,
            'name' => $player->display_name,
            'is_host' => (bool) $roomPlayer->pivot->getAttribute('is_host'),
        ];
    }
}

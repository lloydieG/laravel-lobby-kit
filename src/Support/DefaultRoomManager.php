<?php

namespace LloydieG\LaravelLobbyKit\Support;

use LloydieG\LaravelLobbyKit\Contracts\RoomManager;
use LloydieG\LaravelLobbyKit\Exceptions\PlayerAlreadyInRoomException;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Playing;

class DefaultRoomManager implements RoomManager
{
    public function __construct(
        private RoomCodeGenerator $codeGenerator,
    ) {}

    public function createRoom(Player $hostPlayer, ?string $displayName = null): Room
    {
        if ($displayName && ! $hostPlayer->display_name) {
            $hostPlayer->update(['display_name' => $displayName]);
        }

        $room = Room::create([
            'code' => $this->codeGenerator->generate(),
            'host_player_id' => $hostPlayer->id,
            'max_players' => config('lobby-kit.max_players', 8),
        ]);

        $room->players()->attach($hostPlayer, [
            'is_host' => true,
            'is_connected' => true,
            'turn_order' => 1,
            'joined_at' => now(),
        ]);

        return $room;
    }

    public function findByCode(string $code): ?Room
    {
        return Room::where('code', strtoupper($code))->first();
    }

    public function addPlayer(Room $room, Player $player): void
    {
        $existingMembership = $room->players()
            ->where('player_id', $player->id)
            ->first();

        if ($existingMembership !== null) {
            if ((bool) ($existingMembership->pivot->is_connected ?? false)) {
                throw PlayerAlreadyInRoomException::forPlayerAndRoom($player, $room);
            }

            $room->players()->updateExistingPivot($player->id, [
                'is_connected' => true,
                'joined_at' => now(),
            ]);

            return;
        }

        $nextOrder = $room->players()->count() + 1;

        $room->players()->attach($player, [
            'is_host' => false,
            'is_connected' => true,
            'turn_order' => $nextOrder,
            'joined_at' => now(),
        ]);
    }

    public function removePlayer(Room $room, Player $player): void
    {
        if ($this->shouldKeepMembershipForReconnect($room)) {
            $room->players()->updateExistingPivot($player->id, [
                'is_connected' => false,
            ]);

            return;
        }

        $room->players()->detach($player);
    }

    public function kick(Room $room, Player $player): void
    {
        $this->removePlayer($room, $player);
    }

    public function isFull(Room $room): bool
    {
        return $room->players()->count() >= $room->max_players;
    }

    public function playerCount(Room $room): int
    {
        return $room->players()->count();
    }

    private function shouldKeepMembershipForReconnect(Room $room): bool
    {
        return $room->state instanceof Playing
            && $room->currentRound()?->finished_at === null;
    }
}

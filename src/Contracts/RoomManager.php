<?php

namespace LloydieG\LaravelLobbyKit\Contracts;

use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

interface RoomManager
{
    /**
     * Create a new room with the given player as host.
     */
    public function createRoom(Player $hostPlayer, ?string $displayName = null): Room;

    /**
     * Find a room by its code (case-insensitive). Returns null if not found.
     */
    public function findByCode(string $code): ?Room;

    /**
     * Add a player to a room.
     */
    public function addPlayer(Room $room, Player $player): void;

    /**
     * Remove a player from a room.
     */
    public function removePlayer(Room $room, Player $player): void;

    /**
     * Kick a player from a room (host-only action).
     */
    public function kick(Room $room, Player $player): void;

    /**
     * Check if a room is full.
     */
    public function isFull(Room $room): bool;

    /**
     * Get the current player count for a room.
     */
    public function playerCount(Room $room): int;
}

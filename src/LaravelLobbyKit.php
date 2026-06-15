<?php

namespace LloydieG\LaravelLobbyKit;

use LloydieG\LaravelLobbyKit\Actions\CompleteRound;
use LloydieG\LaravelLobbyKit\Actions\CreateRoom;
use LloydieG\LaravelLobbyKit\Actions\JoinRoom;
use LloydieG\LaravelLobbyKit\Actions\KickPlayer;
use LloydieG\LaravelLobbyKit\Actions\LeaveRoom;
use LloydieG\LaravelLobbyKit\Actions\StartGame;
use LloydieG\LaravelLobbyKit\Contracts\GameEngine;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;

class LaravelLobbyKit
{
    public function createRoom(Player $hostPlayer, ?string $displayName = null): Room
    {
        return app(CreateRoom::class)->execute($hostPlayer, $displayName);
    }

    public function joinRoom(string $code, Player $player, ?string $displayName = null): Room
    {
        return app(JoinRoom::class)->execute($code, $player, $displayName);
    }

    public function leaveRoom(Room $room, Player $player): void
    {
        app(LeaveRoom::class)->execute($room, $player);
    }

    public function kick(Room $room, Player $target, Player $requestedBy): void
    {
        app(KickPlayer::class)->execute($room, $target, $requestedBy);
    }

    public function startGame(Room $room, GameEngine $engine, Player $requestedBy): ?GameRound
    {
        return app(StartGame::class)->execute($room, $engine, $requestedBy);
    }

    public function completeRound(Room $room, GameEngine $engine, GameRound $round): void
    {
        app(CompleteRound::class)->execute($room, $engine, $round);
    }
}

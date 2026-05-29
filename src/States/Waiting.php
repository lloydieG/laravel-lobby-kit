<?php

namespace LloydieG\LaravelLobbyKit\States;

class Waiting extends RoomState
{
    public function label(): string
    {
        return 'waiting';
    }

    public function canJoin(): bool
    {
        return true;
    }

    public function canStart(): bool
    {
        return true;
    }
}

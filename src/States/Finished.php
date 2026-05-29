<?php

namespace LloydieG\LaravelLobbyKit\States;

class Finished extends RoomState
{
    public function label(): string
    {
        return 'finished';
    }

    public function canJoin(): bool
    {
        return false;
    }

    public function canStart(): bool
    {
        return false;
    }
}

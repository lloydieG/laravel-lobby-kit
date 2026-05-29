<?php

namespace LloydieG\LaravelLobbyKit\States;

class Playing extends RoomState
{
    public function label(): string
    {
        return 'playing';
    }

    public function canJoin(): bool
    {
        return (bool) config('lobby-kit.allow_late_join', false);
    }

    public function canStart(): bool
    {
        return false;
    }
}

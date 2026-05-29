<?php

namespace LloydieG\LaravelLobbyKit\States;

use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class RoomState extends State
{
    abstract public function label(): string;

    abstract public function canJoin(): bool;

    abstract public function canStart(): bool;

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Waiting::class)
            ->allowTransition(Waiting::class, Playing::class)
            ->allowTransition(Playing::class, Finished::class)
            ->allowTransition(Finished::class, Waiting::class);
    }
}

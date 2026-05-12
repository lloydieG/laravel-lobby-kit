<?php

namespace LloydieG\LaravelLobbyKit\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \LloydieG\LaravelLobbyKit\LaravelLobbyKit
 */
class LaravelLobbyKit extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \LloydieG\LaravelLobbyKit\LaravelLobbyKit::class;
    }
}

<?php

namespace LloydieG\LaravelLobbyKit\Exceptions;

class RoomNotFoundException extends LobbyKitException
{
    public static function forCode(string $code): self
    {
        return new self("No room found with code [{$code}]. Check the code and try again.");
    }
}

<?php

namespace LloydieG\LaravelLobbyKit\Exceptions;

class NotHostException extends LobbyKitException
{
    public static function forAction(string $action): self
    {
        return new self("Only the room host can {$action}. Ask the host to perform this action.");
    }
}

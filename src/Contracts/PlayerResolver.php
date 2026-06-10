<?php

namespace LloydieG\LaravelLobbyKit\Contracts;

use Illuminate\Http\Request;
use LloydieG\LaravelLobbyKit\Models\Player;

interface PlayerResolver
{
    /**
     * Resolve a player from the current request (e.g., via cookie token).
     */
    public function resolve(Request $request): ?Player;

    /**
     * Create a new guest player and return the token.
     */
    public function createGuestPlayer(?string $displayName = null): array;
}

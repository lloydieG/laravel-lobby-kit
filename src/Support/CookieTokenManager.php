<?php

namespace LloydieG\LaravelLobbyKit\Support;

use Illuminate\Http\Request;
use LloydieG\LaravelLobbyKit\Contracts\PlayerResolver;
use LloydieG\LaravelLobbyKit\Models\Player;

class CookieTokenManager implements PlayerResolver
{
    public function resolve(Request $request): ?Player
    {
        $token = $request->cookie($this->cookieName());

        if (! $token) {
            return null;
        }

        return Player::where('token', $token)->first();
    }

    /**
     * Create a new guest player and return the player and token.
     *
     * @return array{player: Player, token: string}
     */
    public function createGuestPlayer(?string $displayName = null): array
    {
        $token = $this->createToken();

        $player = Player::create([
            'token' => $token,
            'display_name' => $displayName,
        ]);

        return ['player' => $player, 'token' => $token];
    }

    public function createToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function cookieName(): string
    {
        return config('lobby-kit.cookie_name', 'lobby_kit_player');
    }

    public function cookieLifetime(): ?int
    {
        return config('lobby-kit.cookie_lifetime');
    }
}

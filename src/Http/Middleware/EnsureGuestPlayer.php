<?php

namespace LloydieG\LaravelLobbyKit\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use LloydieG\LaravelLobbyKit\Support\CookieTokenManager;
use Symfony\Component\HttpFoundation\Response;

class EnsureGuestPlayer
{
    public function __construct(
        private CookieTokenManager $tokenManager,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $player = $this->tokenManager->resolve($request);

        if (! $player) {
            $result = $this->tokenManager->createGuestPlayer();
            $player = $result['player'];
            $token = $result['token'];

            $request->attributes->set('lobby_kit_player', $player);
            $request->setUserResolver(static fn () => $player);

            $cookieName = $this->tokenManager->cookieName();
            $lifetime = $this->tokenManager->cookieLifetime();

            return $next($request)->withCookie(
                cookie($cookieName, $token, $lifetime)
            );
        }

        $request->attributes->set('lobby_kit_player', $player);
        $request->setUserResolver(static fn () => $player);

        return $next($request);
    }
}

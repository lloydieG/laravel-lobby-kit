<?php

namespace LloydieG\LaravelLobbyKit\Support;

class ChannelNames
{
    public static function roomPrefix(): string
    {
        return (string) preg_replace('/^presence-/', '', (string) config('lobby-kit.channel_prefix', 'lobby-kit.room'));
    }

    public static function roomPresence(string $roomCode): string
    {
        return self::roomPrefix().'.'.strtoupper($roomCode);
    }
}

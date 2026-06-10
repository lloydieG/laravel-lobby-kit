<?php

namespace LloydieG\LaravelLobbyKit\Support;

use LloydieG\LaravelLobbyKit\Models\Room;

class RoomCodeGenerator
{
    /** Excludes confusing characters: 0/O, 1/I/L */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function generate(): string
    {
        $length = (int) config('lobby-kit.room_code_length', 4);

        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Room::where('code', $code)->exists());

        return $code;
    }
}

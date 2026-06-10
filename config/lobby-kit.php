<?php

// config for LloydieG/LaravelLobbyKit
return [

    /*
    |--------------------------------------------------------------------------
    | Table Prefix
    |--------------------------------------------------------------------------
    |
    | All database tables created by this package will use this prefix.
    | Change this if you have naming conflicts with existing tables.
    |
    */
    'table_prefix' => 'lobby_kit_',

    /*
    |--------------------------------------------------------------------------
    | Room Code Length
    |--------------------------------------------------------------------------
    |
    | The number of characters in generated room codes. Longer codes reduce
    | collision probability but are harder to type on mobile devices.
    |
    */
    'room_code_length' => 4,

    /*
    |--------------------------------------------------------------------------
    | Max Players Per Room
    |--------------------------------------------------------------------------
    |
    | The default maximum number of players allowed in a single room.
    | Individual games can override this via their GameEngine settings.
    |
    */
    'max_players' => 8,

    /*
    |--------------------------------------------------------------------------
    | Player Cookie Name
    |--------------------------------------------------------------------------
    |
    | The cookie used to identify guest players across sessions.
    | This enables reconnection without requiring authentication.
    |
    */
    'cookie_name' => 'lobby_kit_player',

    /*
    |--------------------------------------------------------------------------
    | Cookie Lifetime (minutes)
    |--------------------------------------------------------------------------
    |
    | How long the player identification cookie persists.
    | Set to null for a session-only cookie, or a large number for persistence.
    |
    */
    'cookie_lifetime' => 60 * 24 * 30, // 30 days

    /*
    |--------------------------------------------------------------------------
    | Route Prefix
    |--------------------------------------------------------------------------
    |
    | The URL prefix for any routes registered by this package.
    | Set to null to disable package route registration entirely.
    |
    */
    'route_prefix' => 'lobby-kit',

    /*
    |--------------------------------------------------------------------------
    | Route Middleware
    |--------------------------------------------------------------------------
    |
    | Middleware applied to all routes registered by this package.
    |
    */
    'route_middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Broadcast Channel Prefix
    |--------------------------------------------------------------------------
    |
    | The prefix for all presence channels used by this package.
    |
    */
    'channel_prefix' => 'lobby-kit.room',

    /*
    |--------------------------------------------------------------------------
    | Host Disconnect Timeout (seconds)
    |--------------------------------------------------------------------------
    |
    | If the host disconnects for longer than this duration, the next
    | connected player will be automatically promoted to host.
    | Set to null to disable automatic host reassignment.
    |
    */
    'host_disconnect_timeout' => 60,

    /*
    |--------------------------------------------------------------------------
    | Allow Late Join
    |--------------------------------------------------------------------------
    |
    | Whether players can join a room after the game has started.
    | Individual games can override this via their GameEngine settings.
    |
    */
    'allow_late_join' => false,

    /*
    |--------------------------------------------------------------------------
    | Default Round Timer (seconds)
    |--------------------------------------------------------------------------
    |
    | Optional server-side countdown applied by compatible game engines.
    | Set to null or 0 to disable timed auto-advance by default.
    |
    */
    'default_round_timer_seconds' => 0,

];

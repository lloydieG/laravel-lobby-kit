<?php

namespace LloydieG\LaravelLobbyKit\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\Support\ChannelNames;

class TurnSubmitted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public Room $room,
        public GameRound $round,
        public int $playerId,
        public array $payload,
    ) {}

    /** @return array<int, PresenceChannel> */
    public function broadcastOn(): array
    {
        return [
            new PresenceChannel(ChannelNames::roomPresence($this->room->code)),
        ];
    }

    public function broadcastAs(): string
    {
        return 'lobby-kit.turn-submitted';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'room_code' => $this->room->code,
            'round_id' => $this->round->id,
            'round_number' => $this->round->round_number,
            'player_id' => $this->playerId,
            'payload' => $this->payload,
        ];
    }
}

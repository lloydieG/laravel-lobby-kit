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

class RoundFinished implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<int, int>  $scores  Player ID => points earned
     */
    public function __construct(
        public Room $room,
        public GameRound $round,
        public array $scores,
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
        return 'lobby-kit.round-finished';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'round_number' => $this->round->round_number,
            'round_id' => $this->round->id,
            'scores' => $this->scores,
        ];
    }
}

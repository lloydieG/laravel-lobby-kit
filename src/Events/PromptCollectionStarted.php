<?php

namespace LloydieG\LaravelLobbyKit\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\Support\ChannelNames;

class PromptCollectionStarted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Room $room,
        public string $endsAt,
        public int $requiredPerPlayer,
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
        return 'lobby-kit.prompt-collection-started';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'room_code' => $this->room->code,
            'ends_at' => $this->endsAt,
            'required_per_player' => $this->requiredPerPlayer,
        ];
    }
}

<?php

namespace LloydieG\LaravelLobbyKit\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\Support\ChannelNames;

class PromptScenarioSubmitted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Room $room,
        public int $playerId,
        public int $submittedCount,
        public int $requiredPerPlayer,
        public int $completedPlayers,
        public int $totalPlayers,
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
        return 'lobby-kit.prompt-scenario-submitted';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'room_code' => $this->room->code,
            'player_id' => $this->playerId,
            'submitted_count' => $this->submittedCount,
            'required_per_player' => $this->requiredPerPlayer,
            'completed_players' => $this->completedPlayers,
            'total_players' => $this->totalPlayers,
        ];
    }
}

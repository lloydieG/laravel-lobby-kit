<?php

namespace LloydieG\LaravelLobbyKit\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use LloydieG\LaravelLobbyKit\Actions\CreateRoom;
use LloydieG\LaravelLobbyKit\Actions\JoinRoom;
use LloydieG\LaravelLobbyKit\Exceptions\LobbyKitException;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\Support\ChannelNames;

class Lobby extends Component
{
    public ?Room $room = null;

    public ?Player $currentPlayer = null;

    public string $joinCode = '';

    public string $displayName = '';

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->currentPlayer = request()->attributes->get('lobby_kit_player');
    }

    public function createRoom(): void
    {
        $this->errorMessage = null;

        try {
            $this->room = app(CreateRoom::class)
                ->execute($this->currentPlayer, $this->displayName ?: null);
        } catch (LobbyKitException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function joinRoom(): void
    {
        $this->errorMessage = null;

        try {
            $this->room = app(JoinRoom::class)
                ->execute($this->joinCode, $this->currentPlayer, $this->displayName ?: null);
        } catch (LobbyKitException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    /**
     * @return array<string, string>
     */
    protected function getListeners(): array
    {
        if (! $this->room) {
            return [];
        }

        $channelName = ChannelNames::roomPresence($this->room->code);

        return [
            "echo-presence:{$channelName},lobby-kit.player-joined" => 'refreshRoom',
            "echo-presence:{$channelName},lobby-kit.player-left" => 'refreshRoom',
            "echo-presence:{$channelName},lobby-kit.player-kicked" => 'refreshRoom',
            "echo-presence:{$channelName},lobby-kit.turn-submitted" => 'refreshRoom',
            "echo-presence:{$channelName},lobby-kit.round-started" => 'refreshRoom',
            "echo-presence:{$channelName},lobby-kit.round-finished" => 'refreshRoom',
            "echo-presence:{$channelName},lobby-kit.game-finished" => 'refreshRoom',
        ];
    }

    public function refreshRoom(): void
    {
        $this->room?->refresh()->load(['players', 'gameRounds.turns']);
    }

    /** @return View */
    public function render()
    {
        return view('lobby-kit::lobby');
    }
}

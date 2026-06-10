<?php

namespace LloydieG\LaravelLobbyKit\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\Support\ChannelNames;

class Scoreboard extends Component
{
    public Room $room;

    /** @var array<int, array{player_id: int, total_score: int, rank: int}> */
    public array $results = [];

    public function mount(Room $room): void
    {
        $this->room = $room;
        $this->loadResults();
    }

    public function loadResults(): void
    {
        $this->room->refresh()->load(['gameRounds.turns', 'players']);

        $scores = [];

        foreach ($this->room->gameRounds as $round) {
            foreach ($round->turns as $turn) {
                $playerId = $turn->player_id;
                $scores[$playerId] = ($scores[$playerId] ?? 0) + ($turn->score ?? 0);
            }
        }

        arsort($scores);

        $rank = 1;
        $this->results = [];

        foreach ($scores as $playerId => $totalScore) {
            $this->results[] = [
                'player_id' => $playerId,
                'total_score' => $totalScore,
                'rank' => $rank++,
            ];
        }
    }

    /**
     * @return array<string, string>
     */
    protected function getListeners(): array
    {
        $channelName = ChannelNames::roomPresence($this->room->code);

        return [
            "echo-presence:{$channelName},lobby-kit.turn-submitted" => 'loadResults',
            "echo-presence:{$channelName},lobby-kit.round-started" => 'loadResults',
            "echo-presence:{$channelName},lobby-kit.round-finished" => 'loadResults',
            "echo-presence:{$channelName},lobby-kit.game-finished" => 'loadResults',
        ];
    }

    /** @return View */
    public function render()
    {
        return view('lobby-kit::scoreboard');
    }
}

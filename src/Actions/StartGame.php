<?php

namespace LloydieG\LaravelLobbyKit\Actions;

use Illuminate\Support\Collection;
use LloydieG\LaravelLobbyKit\Contracts\GameEngine;
use LloydieG\LaravelLobbyKit\Events\PromptCollectionStarted;
use LloydieG\LaravelLobbyKit\Events\RoundStarted;
use LloydieG\LaravelLobbyKit\Exceptions\GameAlreadyStartedException;
use LloydieG\LaravelLobbyKit\Exceptions\InsufficientPlayersException;
use LloydieG\LaravelLobbyKit\Exceptions\NotHostException;
use LloydieG\LaravelLobbyKit\Models\GameRound;
use LloydieG\LaravelLobbyKit\Models\Player;
use LloydieG\LaravelLobbyKit\Models\Room;
use LloydieG\LaravelLobbyKit\States\Playing;

class StartGame
{
    /**
     * @throws NotHostException
     * @throws GameAlreadyStartedException
     * @throws InsufficientPlayersException
     */
    public function execute(Room $room, GameEngine $engine, Player $requestedBy): ?GameRound
    {
        if ($room->host_player_id !== $requestedBy->id) {
            throw NotHostException::forAction('start the game');
        }

        if (! $room->state->canStart()) {
            throw new GameAlreadyStartedException(
                "Room [{$room->code}] is not in a state that allows starting a game."
            );
        }

        $settings = collect($engine->defaultSettings())
            ->merge($this->roomSettings($room))
            ->except(['final_results', 'winner_player_id']);

        $minPlayers = (int) $settings->get('minPlayers', 2);

        if ($room->players()->count() < $minPlayers) {
            throw InsufficientPlayersException::forRoom($room, $minPlayers);
        }

        $promptCollectionSeconds = max(0, (int) $settings->get('prompt_collection_seconds', 0));
        $promptsPerPlayer = max(0, (int) $settings->get('prompts_per_player', 0));

        if ($promptCollectionSeconds > 0 && $promptsPerPlayer > 0) {
            $settings = $settings
                ->put('phase', 'prompt_collection')
                ->put('prompt_collection', [
                    'required_per_player' => $promptsPerPlayer,
                    'ends_at' => now()->addSeconds($promptCollectionSeconds)->toIso8601String(),
                    'submissions' => [],
                ]);
        } else {
            $settings = $settings
                ->put('phase', 'rounds')
                ->except(['prompt_collection']);
        }

        $room->update(['settings' => $settings->all()]);
        $room->state->transitionTo(Playing::class);

        if ($promptCollectionSeconds > 0 && $promptsPerPlayer > 0) {
            event(new PromptCollectionStarted(
                $room,
                (string) data_get($settings->all(), 'prompt_collection.ends_at', ''),
                $promptsPerPlayer,
            ));

            return null;
        }

        $round = $engine->startRound($room, 1);

        event(new RoundStarted($room, $round));

        return $round;
    }

    /** @return Collection<string, mixed> */
    private function roomSettings(Room $room): Collection
    {
        return collect(is_array($room->settings) ? $room->settings : []);
    }
}

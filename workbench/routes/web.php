<?php

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use LloydieG\LaravelLobbyKit\Actions\CompleteRound;
use LloydieG\LaravelLobbyKit\Actions\JoinRoom;
use LloydieG\LaravelLobbyKit\Actions\StartGame;
use LloydieG\LaravelLobbyKit\Events\TurnSubmitted;
use LloydieG\LaravelLobbyKit\Exceptions\LobbyKitException;
use LloydieG\LaravelLobbyKit\Http\Middleware\EnsureGuestPlayer;
use LloydieG\LaravelLobbyKit\LaravelLobbyKit;
use LloydieG\LaravelLobbyKit\Models\Room;
use Workbench\App\Support\WorkbenchDemoGameEngine;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['web', EnsureGuestPlayer::class])->group(function (): void {
    Route::get('/play', function (Request $request) {
        $currentPlayer = $request->attributes->get('lobby_kit_player');
        $requestedCode = strtoupper((string) $request->query('code', ''));
        $activeRoom = Room::query()
            ->whereHas('players', fn ($query) => $query->where('player_id', $currentPlayer->id))
            ->with(['players', 'gameRounds.turns'])
            ->latest('id')
            ->first();

        $requestedRoom = null;

        if ($requestedCode !== '') {
            $requestedRoom = Room::query()
                ->where('code', $requestedCode)
                ->whereHas('players', fn ($query) => $query->where('player_id', $currentPlayer->id))
                ->with(['players', 'gameRounds.turns'])
                ->first();
        }

        $room = $requestedRoom ?? $activeRoom;

        return view('play', [
            'currentPlayer' => $currentPlayer,
            'room' => $room,
            'requestedCode' => $requestedCode,
        ]);
    })->name('workbench.play');

    Route::post('/play/create', function (Request $request): RedirectResponse {
        $currentPlayer = $request->attributes->get('lobby_kit_player');
        $displayName = trim((string) $request->input('display_name', ''));

        try {
            $room = app(LaravelLobbyKit::class)
                ->createRoom($currentPlayer, $displayName !== '' ? $displayName : null);
        } catch (LobbyKitException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('workbench.play', ['code' => $room->code])
            ->with('status', 'Room created. Share the code and start playing.');
    })->name('workbench.play.create');

    Route::post('/play/join', function (Request $request): RedirectResponse {
        $request->validate([
            'code' => ['required', 'string', 'max:12'],
        ]);

        $currentPlayer = $request->attributes->get('lobby_kit_player');
        $displayName = trim((string) $request->input('display_name', ''));
        $code = strtoupper((string) $request->input('code'));

        try {
            app(JoinRoom::class)->execute($code, $currentPlayer, $displayName !== '' ? $displayName : null);
        } catch (LobbyKitException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('workbench.play', ['code' => $code])
            ->with('status', "Joined room {$code}.");
    })->name('workbench.play.join');

    Route::post('/play/{code}/start', function (Request $request, string $code): RedirectResponse {
        $currentPlayer = $request->attributes->get('lobby_kit_player');
        $room = Room::query()->where('code', strtoupper($code))->firstOrFail();

        try {
            $round = app(StartGame::class)->execute($room, new WorkbenchDemoGameEngine, $currentPlayer);
        } catch (LobbyKitException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $status = $round === null
            ? 'Game started. Prompt collection is now active.'
            : 'Game started. Round 1 is live.';

        return redirect()->route('workbench.play', ['code' => $room->code])
            ->with('status', $status);
    })->name('workbench.play.start');

    Route::post('/play/{code}/submit', function (Request $request, string $code): RedirectResponse {
        $currentPlayer = $request->attributes->get('lobby_kit_player');
        $room = Room::query()
            ->where('code', strtoupper($code))
            ->with('gameRounds.turns')
            ->firstOrFail();

        $round = $room->currentRound();

        if (! $round) {
            return back()->with('error', 'There is no active round to submit yet.');
        }

        (new WorkbenchDemoGameEngine)->submitTurn($round, $currentPlayer->id, [
            'choice' => (string) $request->input('choice', 'A'),
        ]);

        event(new TurnSubmitted($room, $round, $currentPlayer->id, [
            'choice' => (string) $request->input('choice', 'A'),
        ]));

        return redirect()->route('workbench.play', ['code' => $room->code])
            ->with('status', 'Turn submitted for the current round.');
    })->name('workbench.play.submit');

    Route::post('/play/{code}/complete-round', function (Request $request, string $code): RedirectResponse {
        $room = Room::query()->where('code', strtoupper($code))->firstOrFail();
        $round = $room->currentRound();

        if (! $round) {
            return back()->with('error', 'No round is active. Start the game first.');
        }

        try {
            app(CompleteRound::class)->execute($room, new WorkbenchDemoGameEngine, $round);
        } catch (LobbyKitException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('workbench.play', ['code' => $room->code])
            ->with('status', 'Round completed.');
    })->name('workbench.play.complete-round');
});

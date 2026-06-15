<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Playground — laravel-lobby-kit</title>
    @vite(['resources/css/app.css', 'resources/js/echo.js'])
    @livewireStyles
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen m-0 font-sans">
<div class="max-w-4xl mx-auto p-6 space-y-6">
    <header class="space-y-1">
        <h1 class="text-3xl font-semibold">Playground</h1>
        <p class="text-gray-600">Create a room, join with another browser tab, start a game, and progress rounds.</p>
        <p class="text-xs text-gray-500">Assets: {{ file_exists(public_path('hot')) ? 'Vite hot reload' : 'built manifest' }}</p>
        <p class="text-xs text-gray-500">
            Realtime:
            <span id="realtime-badge" class="inline-flex items-center rounded bg-gray-200 px-2 py-0.5 text-gray-700">checking...</span>
        </p>
    </header>
    @if (session('status'))
        <div class="rounded border border-green-200 bg-green-50 px-4 py-3 text-green-700">
            {{ session('status') }}
        </div>
    @endif
    @if (session('error'))
        <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-red-700">
            {{ session('error') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-red-700">
            {{ $errors->first() }}
        </div>
    @endif
    <section class="rounded border bg-white p-4">
        <p class="text-sm text-gray-600">You are playing as:</p>
        <p class="font-medium">{{ $currentPlayer->display_name ?? 'Guest #'.$currentPlayer->id }}</p>
    </section>
    @if (! $room)
        <section class="grid md:grid-cols-2 gap-4">
            <form method="POST" action="{{ route('workbench.play.create') }}" class="rounded border bg-white p-4 space-y-3">
                @csrf
                <h2 class="font-semibold">Create Room</h2>
                <label class="block text-sm text-gray-700" for="display_name_create">Display name</label>
                <input id="display_name_create" name="display_name" type="text" value="{{ old('display_name') }}" class="w-full border rounded px-3 py-2" placeholder="Your name">
                <button type="submit" class="rounded bg-black text-white px-4 py-2">Create</button>
            </form>
            <form method="POST" action="{{ route('workbench.play.join') }}" class="rounded border bg-white p-4 space-y-3">
                @csrf
                <h2 class="font-semibold">Join Room</h2>
                <label class="block text-sm text-gray-700" for="code">Room code</label>
                <input id="code" name="code" type="text" value="{{ old('code', $requestedCode) }}" class="w-full border rounded px-3 py-2 uppercase" placeholder="ABCD" required>
                <label class="block text-sm text-gray-700" for="display_name_join">Display name</label>
                <input id="display_name_join" name="display_name" type="text" value="{{ old('display_name') }}" class="w-full border rounded px-3 py-2" placeholder="Your name">
                <button type="submit" class="rounded bg-blue-600 text-white px-4 py-2">Join</button>
            </form>
        </section>
    @elseif ($requestedCode !== '' && $requestedCode !== $room->code)
        <section class="rounded border border-amber-200 bg-amber-50 px-4 py-3 text-amber-700">
            You are already in room {{ $room->code }}. Leave it first to join {{ $requestedCode }}.
        </section>
    @endif
    @if ($room)
        @livewire('play-room-panel', ['roomCode' => $room->code, 'currentPlayerId' => $currentPlayer->id])
    @endif
</div>
@livewireScripts
<script>
    (() => {
        const realtimeBadge = document.getElementById('realtime-badge');

        const paintRealtimeBadge = (detail) => {
            if (!realtimeBadge || !detail) {
                return;
            }

            const enabled = detail.enabled === true;
            const reason = detail.reason ? ` (${detail.reason})` : '';

            realtimeBadge.textContent = enabled ? `enabled${reason}` : `disabled${reason}`;
            realtimeBadge.className = enabled
                ? 'inline-flex items-center rounded bg-green-100 px-2 py-0.5 text-green-800'
                : 'inline-flex items-center rounded bg-red-100 px-2 py-0.5 text-red-800';
        };

        paintRealtimeBadge(window.LobbyKitRealtime ?? null);

        if (window.__lobbyKitRealtimeListener) {
            window.removeEventListener('lobby-kit:realtime-status', window.__lobbyKitRealtimeListener);
        }

        window.__lobbyKitRealtimeListener = (event) => paintRealtimeBadge(event.detail);
        window.addEventListener('lobby-kit:realtime-status', window.__lobbyKitRealtimeListener);
    })();
</script>
</body>
</html>

<div>
    @if ($errorMessage)
        <div class="lobby-kit-error" role="alert">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($room)
        <div class="lobby-kit-room">
            <h2>Room: {{ $room->code }}</h2>
            <p>Status: {{ $room->state->label() }}</p>

            <h3>Players ({{ $room->players->count() }}/{{ $room->max_players }})</h3>
            <ul>
                @foreach ($room->players as $player)
                    <li>
                        {{ $player->display_name ?? 'Anonymous' }}
                        @if ($player->pivot->is_host)
                            <span class="lobby-kit-host-badge">(Host)</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="lobby-kit-join-form">
            <div>
                <label for="displayName">Display Name</label>
                <input type="text" id="displayName" wire:model="displayName" placeholder="Enter your name" />
            </div>

            <div class="lobby-kit-actions">
                <div>
                    <button wire:click="createRoom" type="button">Create Room</button>
                </div>

                <div>
                    <label for="joinCode">Room Code</label>
                    <input type="text" id="joinCode" wire:model="joinCode" placeholder="ABCD" maxlength="6" />
                    <button wire:click="joinRoom" type="button">Join Room</button>
                </div>
            </div>
        </div>
    @endif
</div>

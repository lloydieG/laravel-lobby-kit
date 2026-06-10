<div>
    <h2>Scoreboard — Room {{ $room->code }}</h2>

    @if (count($results) > 0)
        <table class="lobby-kit-scoreboard">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Player</th>
                    <th>Score</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($results as $result)
                    @php
                        $player = $room->players->firstWhere('id', $result['player_id']);
                    @endphp
                    <tr>
                        <td>{{ $result['rank'] }}</td>
                        <td>{{ $player?->display_name ?? 'Unknown' }}</td>
                        <td>{{ $result['total_score'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>No scores yet.</p>
    @endif
</div>

<section class="rounded border bg-white p-4 space-y-4" wire:poll.1s="tickRoundTimer">
	@if ($statusMessage)
		<div class="rounded border border-green-200 bg-green-50 px-4 py-3 text-green-700">
			{{ $statusMessage }}
		</div>
	@endif

	@if ($errorMessage)
		<div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-red-700">
			{{ $errorMessage }}
		</div>
	@endif

	<div class="flex items-start justify-between gap-4">
		<div>
			<h2 class="font-semibold">Room {{ $room->code }}</h2>
			<p class="text-sm text-gray-600">State: {{ $room->state->label() }}</p>
		</div>
		@if ($isPromptCollectionActive && $promptCollectionEndsAtIso && $promptCollectionDurationSeconds > 0)
			<div
				wire:key="prompt-collection-timer"
				x-data="{
					endsAtMs: Date.parse(@js($promptCollectionEndsAtIso)),
					totalMs: @js($promptCollectionDurationSeconds * 1000),
					remainingMs: 0,
					start() {
						const tick = () => {
							this.remainingMs = Math.max(0, this.endsAtMs - Date.now());

							if (this.$el.isConnected) {
								requestAnimationFrame(tick);
							}
						};

						tick();
					},
					secondsLeft() {
						return Math.ceil(this.remainingMs / 1000);
					},
					progressPercent() {
						if (this.totalMs <= 0) {
							return 0;
						}

						return Math.max(0, Math.min(100, (this.remainingMs / this.totalMs) * 100));
					}
				}"
				x-init="start()"
				class="w-64 rounded border border-purple-200 bg-purple-50 p-2"
			>
				<p class="text-sm font-medium text-purple-900">Prompt timer: <span x-text="secondsLeft()"></span>s</p>
				<div class="mt-1 h-2 overflow-hidden rounded bg-purple-200">
					<div class="h-full bg-purple-600 transition-[width] duration-100 linear" :style="`width: ${progressPercent()}%`"></div>
				</div>
			</div>
		@endif
		<div class="flex items-center gap-3">
			<button type="button" wire:click="refreshPanel" class="text-sm text-blue-600">Refresh panel</button>
			<button type="button" wire:click="leaveRoom" class="rounded bg-rose-600 px-3 py-1.5 text-sm text-white">Leave room</button>
		</div>
	</div>

	<div>
		<h3 class="font-medium">Players ({{ $room->players->count() }})</h3>
		<ul class="list-disc pl-5">
			@foreach ($room->players as $player)
				<li>
					{{ $player->display_name ?? 'Anonymous' }}
					@if ($player->id === $room->host_player_id)
						<span class="text-xs text-gray-500">(Host)</span>
					@endif
				</li>
			@endforeach
		</ul>
	</div>

	<div class="flex flex-wrap gap-3">
		@if ($isHost)
			<button type="button" wire:click="startGame" class="rounded bg-indigo-600 text-white px-4 py-2">Start Game</button>
			@if (! $isPromptCollectionActive)
				<button type="button" wire:click="completeRound" class="rounded bg-emerald-600 text-white px-4 py-2">Complete Round</button>
			@endif
		@endif

		@if ($currentRound && ! $isPromptCollectionActive)
			<div class="flex flex-wrap items-center gap-2">
				@foreach ($optionLabels as $optionKey => $optionLabel)
					<button
						type="button"
						wire:click="$set('choice', '{{ $optionKey }}')"
						class="rounded border px-3 py-2 text-sm {{ $choice === $optionKey ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-gray-300 text-gray-700' }}"
					>
						{{ $optionLabel }}
					</button>
				@endforeach
				<button type="button" wire:click="submitTurn" class="rounded bg-gray-800 text-white px-4 py-2">Lock in choice</button>
			</div>
		@endif
	</div>

	@if ($isPromptCollectionActive)
		<div class="rounded border bg-purple-50 p-3 space-y-3">
			<h3 class="font-medium">Creation phase</h3>
			<p class="text-sm text-gray-700">
				Submit {{ $requiredPromptSubmissions }} would-you-rather scenarios. Everyone moves to round 1 when all are in or the timer ends.
			</p>
			<p class="text-sm text-gray-600">
				Progress: {{ $submittedPlayersCount }}/{{ $totalPlayersCount }} players finished.
			</p>

			@if ($currentPlayerSubmittedPromptCount < $requiredPromptSubmissions)
				<div class="space-y-2">
					<label for="prompt-left-option" class="block text-sm text-gray-700">
						Think of situation #{{ $currentPlayerSubmittedPromptCount + 1 }}
					</label>
					<div class="grid gap-2 md:grid-cols-2">
						<input
							id="prompt-left-option"
							type="text"
							wire:model.live="promptLeftOptionInput"
							class="w-full border rounded px-3 py-2"
							placeholder="Option A (e.g. be invisible)"
						>
						<input
							id="prompt-right-option"
							type="text"
							wire:model.live="promptRightOptionInput"
							class="w-full border rounded px-3 py-2"
							placeholder="Option B (e.g. fly)"
						>
					</div>
					<button type="button" wire:click="submitPromptScenario" class="rounded bg-purple-700 text-white px-4 py-2">Submit situation</button>
				</div>
			@else
				<p class="text-sm text-purple-900">You submitted all your scenarios. Waiting for other players...</p>
			@endif

			@if ($currentPlayerPromptSubmissions !== [])
				<div>
					<h4 class="text-sm font-medium">Your submitted scenarios</h4>
					<ul class="list-disc pl-5 text-sm text-gray-700">
						@foreach ($currentPlayerPromptSubmissions as $promptScenario)
							<li>{{ $promptScenario }}</li>
						@endforeach
					</ul>
				</div>
			@endif
		</div>
	@endif

	@if ($currentRound && ! $isPromptCollectionActive)
		<div class="rounded border bg-gray-50 p-3">
			<h3 class="font-medium">Current Round #{{ $currentRound->round_number }}</h3>
			<p class="text-sm text-gray-700">{{ $currentRound->payload['prompt'] ?? 'Prompt unavailable' }}</p>
			@if ($roundEndsAtIso && $roundTimerSeconds > 0)
				<div
					wire:key="round-timer-{{ $currentRound->id }}"
					x-data="{
						endsAtMs: Date.parse(@js($roundEndsAtIso)),
						totalMs: @js($roundTimerSeconds * 1000),
						remainingMs: 0,
						start() {
							const tick = () => {
								this.remainingMs = Math.max(0, this.endsAtMs - Date.now());

								if (this.$el.isConnected) {
									requestAnimationFrame(tick);
								}
							};

							tick();
						},
						secondsLeft() {
							return Math.ceil(this.remainingMs / 1000);
						},
						progressPercent() {
							if (this.totalMs <= 0) {
								return 0;
							}

							return Math.max(0, Math.min(100, (this.remainingMs / this.totalMs) * 100));
						}
					}"
					x-init="start()"
					class="mt-2 rounded border border-blue-200 bg-blue-50 p-2"
				>
					<p class="text-sm font-medium text-blue-900">Round ends in <span x-text="secondsLeft()"></span>s</p>
					<div class="mt-1 h-2 overflow-hidden rounded bg-blue-200">
						<div class="h-full bg-blue-600 transition-[width] duration-100 linear" :style="`width: ${progressPercent()}%`"></div>
					</div>
				</div>
			@endif
			@foreach ($optionLabels as $optionKey => $optionLabel)
				<p class="text-sm text-gray-700">{{ $optionKey }}: {{ $optionLabel }}</p>
			@endforeach
			<p class="text-sm text-gray-600">
				Your turn status:
				{{ $currentPlayerTurn && $currentPlayerTurn->submitted_at ? 'Submitted' : 'Not submitted yet' }}
			</p>
			<p class="text-sm text-gray-600">Current picks: {{ $choiceSummaryText }}</p>
		</div>
	@endif

	@if ($room->gameRounds->count() > 0)
		<div>
			<h3 class="font-medium">Round History</h3>
			<ul class="list-disc pl-5">
				@foreach ($room->gameRounds->sortBy('round_number') as $round)
					<li>
						Round {{ $round->round_number }}
						@if ($round->finished_at)
							<span class="text-xs text-gray-500">(finished)</span>
						@endif
					</li>
				@endforeach
			</ul>
		</div>
	@endif

	@if ($winner)
		<div class="rounded border border-amber-200 bg-amber-50 p-3">
			<h3 class="font-medium">Game results</h3>
			<p class="text-sm text-amber-900">Winner (best vote-splitter): {{ $winner['player_name'] }} with {{ $winner['total_score'] }} split points.</p>
			@if ($finalResults !== [])
				<ul class="mt-2 list-disc pl-5 text-sm text-amber-900">
					@foreach ($finalResults as $result)
						<li>#{{ $result['rank'] }} {{ $result['player_name'] }} — {{ $result['total_score'] }} points</li>
					@endforeach
				</ul>
			@endif
		</div>
	@endif
</section>



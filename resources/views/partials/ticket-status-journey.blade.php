@php($activeJourneyStatus = $ticket->journeyStatus())
@php($canUpdateProgress = $canUpdateProgress ?? false)

<div class="ticket-status-journey" aria-label="Perjalanan status tiket">
    @foreach (\App\Models\Ticket::statusJourneySteps() as $step)
        @php($stepTime = $ticket->{$step['time']} ?? null)
        <div class="ticket-status-step {{ $step['key'] }} {{ $activeJourneyStatus === $step['key'] ? 'active' : 'inactive' }}">
            <div class="ticket-status-step-head">
                <span>{{ $loop->iteration }}</span>
                <div>
                    <strong>{{ $step['label'] }}</strong>
                    @if (in_array($step['key'], ['proses', 'konfirmasi'], true) && $stepTime)
                        <small>{{ $stepTime->format('d - m - Y H:i') }}</small>
                    @endif
                </div>
            </div>

            @if ($step['key'] === 'proses')
                <div class="ticket-progress-inline">
                    @if ($canUpdateProgress && in_array($ticket->status, ['proses', 'overdue'], true))
                        <form class="ticket-progress-form" method="POST" action="{{ route($routePrefix.'.tickets.progress-notes.store', $ticket) }}">
                            @csrf
                            <label>Keterangan Proses
                                <textarea name="note" rows="3" placeholder="Tuliskan proses pengerjaan tiket" required>{{ old('note') }}</textarea>
                            </label>
                            <button class="btn btn-primary support-card-action" type="submit">Simpan</button>
                        </form>
                    @endif

                    <div class="ticket-progress-list">
                        @forelse ($ticket->progressNotes->sortBy('created_at') as $progress)
                            <article class="ticket-progress-item">
                                <time>{{ $progress->created_at?->format('d - m - Y H:i') }}</time>
                                <p>{{ $progress->note }}</p>
                            </article>
                        @empty
                            <p class="ticket-progress-empty">Belum ada keterangan proses.</p>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    @endforeach
</div>

@if ($ticket->status === 'overdue')
    <div class="ticket-overdue-note">
        Status tiket Overdue karena melewati batas maksimal {{ $ticket->prioritySlaLabel() }} untuk {{ $ticket->priorityLabel() }}.
    </div>
@endif

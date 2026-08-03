@if (auth()->user()?->role === 'manager')
    <form class="ticket-manager-priority-form" method="POST" action="{{ route('manager.tickets.report-priority.update', $ticket) }}">
        @csrf
        @method('PATCH')
        <label>Pilihan Laporan
            <select name="report" required>
                @foreach (($reportCategories ?? collect()) as $category)
                    <option value="{{ $category['name'] }}" @selected(old('report', $ticket->report) === $category['name'])>
                        {{ $category['name'] }}
                    </option>
                @endforeach
            </select>
        </label>
        <label>Prioritas Tiket
            <select name="priority_override" required>
                @foreach (\App\Models\Ticket::PRIORITIES as $code => $priority)
                    <option value="{{ $code }}" @selected(old('priority_override', $ticket->priority) === $code)>
                        {{ $priority['label'] }} - {{ $priority['sla'] }}
                    </option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-primary support-card-action" type="submit">Simpan</button>
    </form>
@endif

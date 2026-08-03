@extends('layouts.support', ['pageTitle' => 'Detail Tiket', 'activeMenu' => 'tickets'])

@section('content')
    @php($isManager = auth()->user()?->role === 'manager')
    @php($chatDisabled = $ticket->status === 'baru' || ($ticket->status === 'overdue' && ! $ticket->assigned_to) || $ticket->user_id === auth()->id() || ($ticket->status === 'selesai' && $ticket->assigned_to !== auth()->id()))
    <section class="employee-detail-page support-ticket-detail-page">
        <div class="detail-heading-row">
            <h2>Detail Tiket</h2>
        </div>
        <div class="detail-actions-top">
            <span class="detail-priority {{ $ticket->priorityClass() }}">{{ $ticket->priorityLabel() }}</span>
            @if ($chatDisabled)
                <span class="detail-chat-btn disabled" title="{{ $ticket->status === 'baru' ? 'Chat aktif setelah tiket diproses' : ($ticket->user_id === auth()->id() ? 'Chat tidak tersedia untuk tiket yang dibuat sendiri' : 'Riwayat chat hanya tersedia untuk petugas yang menangani tiket') }}"><svg class="icon"><use href="#icon-chat"></use></svg></span>
            @else
                <a class="detail-chat-btn" href="{{ route($routePrefix.'.chat', [...($isManager ? ['mode' => 'employee'] : []), 'ticket' => $ticket->ticket_code, 'employee_id' => $ticket->user_id]) }}" title="Chat"><svg class="icon"><use href="#icon-chat"></use></svg></a>
            @endif
        </div>
        @include('partials.ticket-manager-priority-form', ['ticket' => $ticket, 'reportCategories' => $reportCategories ?? collect()])
        @include('partials.ticket-status-journey', [
            'ticket' => $ticket,
            'canUpdateProgress' => in_array($ticket->status, ['proses', 'overdue'], true) && ($isManager || $ticket->assigned_to === auth()->id()),
        ])

        <div class="employee-detail-card readonly-detail" aria-label="Detail tiket readonly">
            <div class="form-grid two-col">
                <label>ID Tiket<input type="text" value="#{{ $ticket->ticket_code }}" readonly></label>
                <label>Laporan<input type="text" value="{{ $ticket->report }}" readonly></label>
                <label>Prioritas<input type="text" value="{{ $ticket->priorityLabel() }} ({{ $ticket->prioritySlaLabel() }})" readonly></label>
                <label>Pembuat<input type="text" value="{{ $ticket->reporter?->name }}" readonly></label>
                <label>Hotel<input type="text" value="{{ $ticket->hotel }}" readonly></label>
                <label>Tanggal<input type="text" value="{{ $ticket->reported_at?->format('d - m - Y') }}" readonly></label>
                <label>Department<input type="text" value="{{ $ticket->department }}" readonly></label>
                <label>Jam<input type="text" value="{{ $ticket->reported_at?->format('H:i') }}" readonly></label>
                <label>Tim IT Yang Bertugas<input type="text" value="{{ $ticket->assignee?->name ?? 'Belum ditugaskan' }}" readonly></label>
            </div>
            <label>Deskripsi Masalah<textarea rows="5" readonly>{{ $ticket->description }}</textarea></label>
            <label>Keterangan Penyelesaian<textarea rows="5" readonly>{{ $ticket->action_note ?: '-' }}</textarea></label>
        </div>

        <div class="employee-back-row">
            <a class="btn btn-dark employee-back-btn" href="{{ route($routePrefix.'.tickets.index') }}">Kembali</a>
        </div>
    </section>
@endsection

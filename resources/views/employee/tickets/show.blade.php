@extends('layouts.employee', ['pageTitle' => 'History Tiket', 'activeMenu' => 'tickets'])

@section('content')
    <section class="employee-detail-page">
        <div class="support-page-header employee-feature-header">
            <div>
                <h2>Detail Tiket</h2>
                <p>Lihat informasi laporan, status penanganan, dan keterangan penyelesaian tiket.</p>
            </div>
        </div>
        <div class="detail-actions-top">
            <span class="detail-priority {{ $ticket->priorityClass() }}">{{ $ticket->priorityLabel() }}</span>
            @if ($ticket->assigned_to)
                <a class="detail-chat-btn" href="{{ route('employee.chat', ['ticket' => $ticket->ticket_code, 'support_id' => $ticket->assigned_to]) }}" title="Chat"><svg class="icon"><use href="#icon-chat"></use></svg></a>
            @else
                <span class="detail-chat-btn disabled" title="Belum ada IT Support"><svg class="icon"><use href="#icon-chat"></use></svg></span>
            @endif
        </div>
        @include('partials.ticket-status-journey', ['ticket' => $ticket])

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
            <a class="btn btn-dark employee-back-btn" href="{{ route('employee.tickets.index') }}">Kembali</a>
        </div>
    </section>
@endsection

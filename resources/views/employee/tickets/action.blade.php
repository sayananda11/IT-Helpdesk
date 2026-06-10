@extends('layouts.employee', ['pageTitle' => 'Dashboard Tiket', 'activeMenu' => 'tickets'])

@section('content')
    <section class="employee-action-page">
        <div class="action-shell">
            <div class="employee-action-heading">
                <h2>{{ $ticket->status === 'konfirmasi' ? 'Tiket Konfirmasi' : ($ticket->status === 'selesai' ? 'Tiket Selesai' : ($ticket->status === 'batal' ? 'Tiket Batal' : 'Tiket Aktif')) }}</h2>
                <p>Periksa penyelesaian dari IT Support, lalu konfirmasi jika masalah sudah selesai.</p>
            </div>
            <div class="action-card">
                <div class="action-card-header">
                    <span>Tiket - #{{ $ticket->ticket_code }}</span>
                    <a href="{{ route('employee.tickets.index') }}" title="Tutup"><svg class="icon"><use href="#icon-back"></use></svg></a>
                </div>
                <div class="form-grid two-col">
                    <label>Pembuat<input type="text" value="{{ $ticket->reporter?->name }}" readonly></label>
                    <label>Laporan<input type="text" value="{{ $ticket->report }}" readonly></label>
                    <label>Tanggal<input type="text" value="{{ $ticket->reported_at?->format('d - m - Y') }}" readonly></label>
                    <label>Jam<input type="text" value="{{ $ticket->reported_at?->format('H:i') }}" readonly></label>
                    <label>Department<input type="text" value="{{ $ticket->department }}" readonly></label>
                    <label>Hotel<input type="text" value="{{ $ticket->hotel }}" readonly></label>
                </div>
                <label class="ticket-action-note">
                    Deskripsi Masalah
                    <textarea rows="4" readonly>{{ $ticket->description }}</textarea>
                </label>
                <label class="ticket-action-note">
                    Keterangan Penyelesaian
                    <textarea rows="5" readonly>{{ $ticket->action_note ?: '-' }}</textarea>
                </label>
                <div class="action-buttons">
                    @if ($ticket->status === 'konfirmasi')
                        <form id="employeeTicketCancelForm" method="POST" action="{{ route('employee.tickets.cancel', $ticket) }}">
                            @csrf
                            @method('PATCH')
                            <button class="square-action danger" type="submit" title="Batalkan" data-confirm data-confirm-title="Ingin Membatalkan Tiket #{{ $ticket->ticket_code }}" data-confirm-message="konfirmasi membatalkan tiket ini?" data-confirm-yes="Ya" data-confirm-no="Tidak"><svg class="icon"><use href="#icon-x"></use></svg></button>
                        </form>
                    @endif
                    @if ($ticket->assigned_to)
                        <a class="square-action chat" href="{{ route('employee.chat', ['ticket' => $ticket->ticket_code, 'support_id' => $ticket->assigned_to]) }}" title="Chat"><svg class="icon"><use href="#icon-chat"></use></svg></a>
                    @else
                        <span class="square-action chat disabled" title="Belum ada IT Support"><svg class="icon"><use href="#icon-chat"></use></svg></span>
                    @endif
                    @if ($ticket->status === 'konfirmasi')
                        <form id="employeeTicketConfirmForm" method="POST" action="{{ route('employee.tickets.confirm', $ticket) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-primary confirm-action" type="submit" data-confirm data-confirm-title="Tiket - #{{ $ticket->ticket_code }} Telah Selesai" data-confirm-message="konfirmasi selesai tiket ini?" data-confirm-yes="Ya" data-confirm-no="Tidak">Konfirmasi</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection

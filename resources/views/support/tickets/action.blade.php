@extends('layouts.support', ['pageTitle' => 'Aksi Tiket', 'activeMenu' => 'tickets'])

@section('content')
    @php($isManager = auth()->user()?->role === 'manager')
    @php($canConfirmOwnTicket = $ticket->status === 'konfirmasi' && $ticket->user_id === auth()->id())
    @php($actionDisabled = in_array($ticket->status, ['batal', 'selesai'], true) || ($ticket->status === 'konfirmasi' && ! $canConfirmOwnTicket))
    @php($preProcessDisabled = $ticket->status !== 'proses')
    @php($resolutionNoteDisabled = $ticket->status !== 'proses')
    @php($chatDisabled = $preProcessDisabled || $ticket->user_id === auth()->id())

    <section class="employee-action-page support-ticket-action-page">
        <div class="action-shell">
            <h2>{{ $ticket->status === 'konfirmasi' ? 'Tiket Konfirmasi' : ($ticket->status === 'selesai' ? 'Tiket Selesai' : ($ticket->status === 'batal' ? 'Tiket Batal' : 'Tiket Aktif')) }}</h2>
            <div class="action-card">
                <div class="action-card-header">
                    <span>Tiket - #{{ $ticket->ticket_code }}</span>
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
                    <textarea rows="5" data-ticket-action-note @readonly($resolutionNoteDisabled) placeholder="Tuliskan keterangan penyelesaian saat tiket selesai ditangani">{{ old('action_note', $ticket->action_note) }}</textarea>
                </label>
                <div class="action-buttons">
                    <form method="POST" action="{{ route($routePrefix.'.tickets.cancel', $ticket) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action_note" data-ticket-action-note-target>
                        <button class="square-action danger {{ $preProcessDisabled ? 'disabled' : '' }}" type="submit" title="Batalkan" @disabled($preProcessDisabled) data-confirm data-confirm-title="Ingin Membatalkan Tiket #{{ $ticket->ticket_code }}" data-confirm-message="konfirmasi membatalkan tiket ini?" data-confirm-yes="Ya" data-confirm-no="Tidak"><svg class="icon"><use href="#icon-x"></use></svg></button>
                    </form>
                    <button class="square-action sparepart {{ $preProcessDisabled ? 'disabled' : '' }}" type="button" title="Gunakan Sparepart" @disabled($preProcessDisabled) data-ticket-sparepart-toggle><svg class="icon"><use href="#icon-sparepart"></use></svg></button>
                    <div class="ticket-sparepart-picked" data-ticket-sparepart-picked hidden></div>
                    @if ($chatDisabled)
                        <span class="square-action chat disabled" title="{{ $ticket->user_id === auth()->id() ? 'Chat tidak tersedia untuk tiket yang dibuat sendiri' : 'Chat aktif setelah tiket diproses' }}"><svg class="icon"><use href="#icon-chat"></use></svg></span>
                    @else
                        <a class="square-action chat" href="{{ route($routePrefix.'.chat', [...($isManager ? ['mode' => 'employee'] : []), 'ticket' => $ticket->ticket_code, 'employee_id' => $ticket->user_id]) }}" title="Chat"><svg class="icon"><use href="#icon-chat"></use></svg></a>
                    @endif
                    <form id="supportTicketConfirmForm" method="POST" action="{{ route($routePrefix.'.tickets.confirm', $ticket) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action_note" data-ticket-action-note-target>
                        <button class="btn btn-primary confirm-action {{ $actionDisabled ? 'disabled' : '' }}" type="submit" @disabled($actionDisabled) data-confirm data-confirm-title="Tiket - #{{ $ticket->ticket_code }} {{ $ticket->status === 'baru' ? 'Diproses' : ($canConfirmOwnTicket ? 'Selesai' : 'Telah Ditangani') }}" data-confirm-message="{{ $ticket->status === 'baru' ? 'proses tiket ini?' : ($canConfirmOwnTicket ? 'konfirmasi selesai tiket ini?' : 'konfirmasi tiket ini?') }}" data-confirm-yes="Ya" data-confirm-no="Tidak">{{ $ticket->status === 'baru' ? 'Proses' : ($canConfirmOwnTicket ? 'Konfirmasi Selesai' : 'Konfirmasi') }}</button>
                    </form>
                </div>

                <div class="ticket-sparepart-popover" data-ticket-sparepart-popover hidden>
                    <strong>Gunakan Sparepart</strong>
                    <select data-ticket-sparepart-hotel>
                        @foreach ($hotels as $hotel)
                            <option value="{{ $hotel }}" @selected($ticket->hotel === $hotel)>{{ $hotel }}</option>
                        @endforeach
                    </select>
                    <label>Cari<input type="search" data-ticket-sparepart-search></label>
                    <div class="ticket-sparepart-list">
                        @foreach ($spareparts as $part)
                            @php($stockEmpty = (int) $part->stock < 1)
                            <div @class(['is-stock-empty' => $stockEmpty]) data-ticket-sparepart-row data-sparepart-id="{{ $part->id }}" data-hotel="{{ $part->hotel }}" data-name="{{ $part->name }}" data-unit="{{ $part->unit }}">
                                <span>{{ $part->name }} <small>Stok {{ $part->stock }} {{ $part->unit }}</small></span>
                                <button type="button" @disabled($stockEmpty) data-ticket-sparepart-step="-1">-</button>
                                <input form="supportTicketConfirmForm" type="number" name="spareparts[{{ $part->id }}]" min="0" max="{{ $part->stock }}" value="0" @disabled($stockEmpty)>
                                <button type="button" @disabled($stockEmpty) data-ticket-sparepart-step="1">+</button>
                            </div>
                        @endforeach
                    </div>
                    <div class="ticket-sparepart-actions">
                        <button type="button" data-ticket-sparepart-close>Kembali</button>
                        <button type="button" data-ticket-sparepart-use disabled>Gunakan</button>
                    </div>
                </div>
            </div>
            <div class="support-action-footer">
                <a class="btn btn-dark employee-submit-large" href="{{ route($routePrefix.'.tickets.index') }}">Kembali</a>
            </div>
        </div>
    </section>
@endsection

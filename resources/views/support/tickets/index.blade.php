@extends('layouts.support', ['pageTitle' => 'Tiket', 'activeMenu' => 'tickets'])

@section('content')
    @php($isManager = auth()->user()?->role === 'manager')
    <div class="support-page-header">
        <div>
            <h2>{{ $isManager ? 'Kelola Tiket' : 'Tiket Masuk' }}</h2>
            <p>{{ $isManager ? 'Daftar laporan karyawan dan plotting tiket ke IT Support.' : 'Daftar laporan karyawan yang ditangani oleh IT Support.' }}</p>
        </div>
    </div>

    <div class="support-outside-actions">
        <a class="btn btn-primary support-card-action" href="{{ route($routePrefix.'.tickets.create') }}">Buat Tiket</a>
    </div>

    <section class="support-table-card support-ticket-table-card">
        <form class="employee-table-toolbar" method="GET" action="{{ route($routePrefix.'.tickets.index') }}">
            <div class="support-filter-menu">
                <button class="toolbar-control support-filter-trigger" type="button" data-support-filter-toggle aria-expanded="false">
                    <span>Filter</span>
                    <svg class="icon"><use href="#icon-filter"></use></svg>
                </button>
                <div class="support-filter-panel" data-support-filter-panel hidden>
                    <strong>Filter</strong>
                    <input type="text" name="ticket_code" value="{{ $filters['ticket_code'] ?? '' }}" placeholder="ID Tiket">
                    <input type="text" name="staff" value="{{ $filters['staff'] ?? '' }}" placeholder="Nama Staff">
                    <input type="text" name="hotel" value="{{ $filters['hotel'] ?? '' }}" placeholder="Hotel">
                    <input type="text" name="department" value="{{ $filters['department'] ?? '' }}" placeholder="Department">
                    <input type="text" name="report" value="{{ $filters['report'] ?? '' }}" placeholder="Laporan">
                    <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" aria-label="Tanggal">
                    <input type="time" name="time" value="{{ $filters['time'] ?? '' }}" aria-label="Jam">
                    <select name="status" aria-label="Status">
                        <option value="">Status</option>
                        <option value="baru" @selected(($filters['status'] ?? '') === 'baru')>Baru</option>
                        <option value="proses" @selected(($filters['status'] ?? '') === 'proses')>Proses</option>
                        <option value="konfirmasi" @selected(($filters['status'] ?? '') === 'konfirmasi')>Konfirmasi</option>
                        <option value="selesai" @selected(($filters['status'] ?? '') === 'selesai')>Selesai</option>
                        <option value="overdue" @selected(($filters['status'] ?? '') === 'overdue')>Overdue</option>
                        <option value="batal" @selected(($filters['status'] ?? '') === 'batal')>Batal</option>
                    </select>
                    <div class="support-filter-actions">
                        <a href="{{ route($routePrefix.'.tickets.index') }}">Reset</a>
                        <button type="submit">Filter</button>
                    </div>
                </div>
            </div>
            <label class="toolbar-control">Sortir
                <select class="employee-mini-select" name="sort" onchange="this.form.submit()">
                    <option value="newest" @selected($sort === 'newest')>Terbaru</option>
                    <option value="oldest" @selected($sort === 'oldest')>Terlama</option>
                </select>
            </label>
            <label class="employee-search support-ticket-search">Cari
                <input type="search" aria-label="Cari tiket" data-table-search data-target="#supportTicketRows">
            </label>
        </form>

        <div class="employee-table-wrap">
            <table class="employee-ticket-table support-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Tiket</th>
                        <th>Pembuat</th>
                        <th>Hotel</th>
                        <th>Department</th>
                        <th>Laporan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="supportTicketRows">
                    @forelse ($tickets as $ticket)
                        <tr data-table-search-row>
                            <td>{{ ($tickets->firstItem() ?? 1) + $loop->index }}</td>
                            <td><span class="ticket-id-priority {{ $ticket->priorityClass() }}">#{{ $ticket->ticket_code }}</span></td>
                            <td>{{ $ticket->reporter?->name ?? '-' }}</td>
                            <td class="text-center">{{ $ticket->hotel }}</td>
                            <td>{{ $ticket->department }}</td>
                            <td class="text-long">{{ $ticket->report }}</td>
                            <td class="date-col">{{ $ticket->reported_at?->format('d - m - Y') }}</td>
                            <td><span class="table-status {{ $ticket->statusClass() }}">{{ $ticket->statusLabel() }}</span></td>
                            <td>
                                <div class="support-row-actions">
                                    @php($canConfirmOwnTicket = $ticket->status === 'konfirmasi' && $ticket->user_id === auth()->id())
                                    @php($canHandle = (in_array($ticket->status, ['baru', 'overdue'], true) && ! $ticket->assigned_to) || $ticket->assigned_to === auth()->id() || $canConfirmOwnTicket)
                                    @php($actionDisabled = in_array($ticket->status, ['batal', 'selesai'], true) || ($ticket->status === 'konfirmasi' && ! $canConfirmOwnTicket) || ! $canHandle)
                                    @php($plotDisabled = ! in_array($ticket->status, ['baru', 'overdue'], true) || (bool) $ticket->assigned_to)
                                    @if ($isManager)
                                        @if ($plotDisabled)
                                            <span class="table-icon-btn manager-plot-btn disabled" title="Tiket sudah ditangani dan tidak dapat diplot ulang" aria-disabled="true"><svg class="icon"><use href="#icon-users"></use></svg></span>
                                        @else
                                            <button class="table-icon-btn manager-plot-btn" type="button" title="Plotting tiket" data-plot-open="plot-ticket-{{ $ticket->ticket_code }}"><svg class="icon"><use href="#icon-users"></use></svg></button>
                                        @endif
                                    @endif
                                    <form method="POST" action="{{ route($routePrefix.'.tickets.pin', $ticket) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="table-icon-btn {{ $ticket->is_pinned ? 'is-pinned' : '' }}" type="submit" title="Pin / bookmark tiket" data-confirm data-confirm-title="Pin Tiket - #{{ $ticket->ticket_code }}" data-confirm-message="{{ $ticket->is_pinned ? 'Ingin melepas pin / bookmark tiket ini?' : 'Ingin melakukan pin / bookmark tiket ini?' }}" data-confirm-yes="Ya" data-confirm-no="Tidak"><svg class="icon"><use href="#icon-pin"></use></svg></button>
                                    </form>
                                    <a class="table-icon-btn" href="{{ route($routePrefix.'.tickets.show', $ticket) }}" title="Detail"><svg class="icon"><use href="#icon-eye"></use></svg></a>
                                    @if ($actionDisabled)
                                        <span class="table-icon-btn disabled" title="Aksi tiket nonaktif untuk status {{ $ticket->statusLabel() }}" aria-disabled="true"><svg class="icon"><use href="#icon-report"></use></svg></span>
                                    @else
                                        <a class="table-icon-btn" href="{{ route($routePrefix.'.tickets.action', $ticket) }}" title="Aksi tiket"><svg class="icon"><use href="#icon-report"></use></svg></a>
                                    @endif
                                </div>
                                @if ($isManager && ! $plotDisabled)
                                    <div class="plot-modal" id="plot-ticket-{{ $ticket->ticket_code }}" data-plot-modal hidden>
                                        <form class="plot-dialog" method="POST" action="{{ route($routePrefix.'.tickets.plot', $ticket) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="plot-close" type="button" title="Tutup" data-plot-close>x</button>
                                            <strong>Plotting</strong>
                                            <label>
                                                <span><svg class="icon"><use href="#icon-ticket"></use></svg> Tiket #{{ $ticket->ticket_code }}</span>
                                                <input type="hidden" name="ticket_code" value="{{ $ticket->ticket_code }}">
                                            </label>
                                            <label>
                                                <span><svg class="icon"><use href="#icon-users"></use></svg> IT Support</span>
                                                <select name="assigned_to" required>
                                                    <option value="">Pilih IT Support</option>
                                                    @foreach (($supports ?? collect()) as $support)
                                                        <option value="{{ $support->id }}" @selected($ticket->assigned_to === $support->id)>{{ $support->name }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                            <label>
                                                <span><svg class="icon"><use href="#icon-report"></use></svg> Catatan</span>
                                                <textarea name="note" rows="4" placeholder="Segera dikerjakan">{{ old('note') }}</textarea>
                                            </label>
                                            <div class="plot-actions">
                                                <button class="btn btn-primary" type="submit">Plot</button>
                                            </div>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="support-empty-row">Belum ada tiket untuk IT Support.</td>
                        </tr>
                    @endforelse
                    <tr class="support-empty-row" data-table-search-empty hidden>
                        <td colspan="9">Tiket tidak ditemukan.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="employee-pagination">
            <span>Show {{ $tickets->firstItem() ?? 0 }} - {{ $tickets->lastItem() ?? 0 }} of {{ $tickets->total() }} Entries</span>
            <div class="page-arrows">
                @if ($tickets->onFirstPage())
                    <button type="button" aria-label="Sebelumnya" disabled><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></button>
                @else
                    <a href="{{ $tickets->previousPageUrl() }}" aria-label="Sebelumnya"><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></a>
                @endif
                <span>{{ $tickets->currentPage() }}</span>
                @if ($tickets->hasMorePages())
                    <a href="{{ $tickets->nextPageUrl() }}" aria-label="Berikutnya"><svg class="icon"><use href="#icon-chevron"></use></svg></a>
                @else
                    <button type="button" aria-label="Berikutnya" disabled><svg class="icon"><use href="#icon-chevron"></use></svg></button>
                @endif
            </div>
        </div>
    </section>
@endsection

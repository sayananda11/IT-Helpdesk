@extends('layouts.employee', ['pageTitle' => 'Dashboard Tiket', 'activeMenu' => 'tickets'])

@section('content')
    <section class="ticket-page">
        <div class="support-page-header employee-feature-header">
            <div>
                <h2>Kelola Tiket</h2>
                <p>Buat laporan masalah, pantau status tiket, dan konfirmasi penyelesaian dari IT Support.</p>
            </div>
        </div>

        <a class="btn btn-primary employee-create-btn" href="{{ route('employee.tickets.create') }}">Buat Tiket</a>

        <div class="employee-table-card">
            <form class="employee-table-toolbar" method="GET" action="{{ route('employee.tickets.index') }}">
                <div class="support-filter-menu employee-ticket-filter-menu">
                    <button class="toolbar-control support-filter-trigger employee-ticket-filter-trigger" type="button" data-support-filter-toggle aria-expanded="false">
                        <span>Filter</span>
                        <svg class="icon"><use href="#icon-filter"></use></svg>
                    </button>
                    <div class="support-filter-panel employee-ticket-filter-panel" data-support-filter-panel hidden>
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
                            <a href="{{ route('employee.tickets.index') }}">Reset</a>
                            <button type="submit">Filter</button>
                        </div>
                    </div>
                </div>
                <label class="toolbar-control">Sortir
                    <select name="sort" class="employee-mini-select" onchange="this.form.submit()">
                        <option value="newest" @selected(($sort ?? 'newest') === 'newest')>Terbaru</option>
                        <option value="oldest" @selected(($sort ?? 'newest') === 'oldest')>Terlama</option>
                    </select>
                </label>
                <label class="employee-search support-ticket-search">Cari
                    <input type="search" aria-label="Cari tiket" data-table-search data-target="#employeeTicketRows">
                </label>
            </form>

            <div class="employee-table-wrap">
                <table class="employee-ticket-table employee-ticket-index-table">
                    <colgroup>
                        <col class="ticket-col-no">
                        <col class="ticket-col-id">
                        <col class="ticket-col-report">
                        <col class="ticket-col-date">
                        <col class="ticket-col-desc">
                        <col class="ticket-col-status">
                        <col class="ticket-col-action">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Tiket</th>
                            <th>Laporan</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="employeeTicketRows">
                        @forelse ($tickets as $ticket)
                            <tr data-table-search-row>
                                <td>{{ $tickets->firstItem() + $loop->index }}</td>
                                <td><span class="ticket-id-priority {{ $ticket->priorityClass() }}">#{{ $ticket->ticket_code }}</span></td>
                                <td>{{ $ticket->report }}</td>
                                <td>{{ $ticket->reported_at?->format('d - m - Y') }}</td>
                                <td>{{ $ticket->description }}</td>
                                <td>
                                    <span class="table-status {{ $ticket->statusClass() }}">{{ $ticket->statusLabel() }}</span>
                                </td>
                                <td>
                                    <div class="table-row-actions">
                                        <form method="POST" action="{{ route('employee.tickets.pin', $ticket) }}" class="m-0">
                                            @csrf
                                            @method('PATCH')
                                            <button class="table-icon-btn {{ $ticket->is_pinned ? 'is-pinned' : '' }}" type="submit" title="Pin tiket" data-confirm data-confirm-title="Pin Tiket - #{{ $ticket->ticket_code }}" data-confirm-message="{{ $ticket->is_pinned ? 'Ingin melepas pin / bookmark tiket ini?' : 'Ingin melakukan pin / bookmark tiket ini?' }}" data-confirm-yes="Ya" data-confirm-no="Tidak"><svg class="icon"><use href="#icon-pin"></use></svg></button>
                                        </form>
                                        <a class="table-icon-btn" href="{{ route('employee.tickets.show', $ticket) }}" title="Detail tiket"><svg class="icon"><use href="#icon-eye"></use></svg></a>
                                        @if ($ticket->status === 'konfirmasi')
                                            <a class="table-icon-btn" href="{{ route('employee.tickets.action', $ticket) }}" title="Aksi tiket"><svg class="icon"><use href="#icon-doc"></use></svg></a>
                                        @else
                                            <span class="table-icon-btn disabled" title="Aksi tiket aktif saat status Konfirmasi" aria-disabled="true"><svg class="icon"><use href="#icon-doc"></use></svg></span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center">Belum ada tiket.</td>
                            </tr>
                        @endforelse
                        <tr class="support-empty-row" data-table-search-empty hidden>
                            <td colspan="7">Tiket tidak ditemukan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="employee-pagination">
                <span>Show {{ $tickets->firstItem() ?? 0 }}-{{ $tickets->lastItem() ?? 0 }} Of {{ $tickets->total() }} Entries</span>
                <div class="page-arrows">
                    @if ($tickets->onFirstPage())
                        <button type="button" aria-label="Sebelumnya" disabled><svg class="icon"><use href="#icon-back"></use></svg></button>
                    @else
                        <a href="{{ $tickets->previousPageUrl() }}" aria-label="Sebelumnya"><svg class="icon"><use href="#icon-back"></use></svg></a>
                    @endif
                    <strong>{{ $tickets->currentPage() }}</strong>
                    @if ($tickets->hasMorePages())
                        <a href="{{ $tickets->nextPageUrl() }}" aria-label="Berikutnya"><svg class="icon rotate-180"><use href="#icon-back"></use></svg></a>
                    @else
                        <button type="button" aria-label="Berikutnya" disabled><svg class="icon rotate-180"><use href="#icon-back"></use></svg></button>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection

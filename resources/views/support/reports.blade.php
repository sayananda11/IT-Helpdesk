@extends('layouts.support', ['pageTitle' => 'Report', 'activeMenu' => 'reports'])

@section('content')
    <div class="support-page-header">
        <div>
            <h2>Report Harian</h2>
            <p>Ringkasan kegiatan teknis yang sudah dikerjakan oleh tim IT.</p>
        </div>
    </div>

    <div class="support-outside-actions">
        <div>
            <a class="btn btn-primary support-card-action" href="{{ route($routePrefix.'.reports.create') }}">Buat Report</a>
        </div>
    </div>

    <form class="support-monthly-export" method="GET" action="{{ route($routePrefix.'.reports.export.monthly') }}">
        <label>Hotel
            <select name="hotel">
                @foreach ($hotels as $hotel)
                    <option value="{{ $hotel }}" @selected(($filters['hotel'] ?? '') === $hotel)>{{ $hotel }}</option>
                @endforeach
            </select>
        </label>
        <label>Bulan
            <select name="month">
                @foreach ($months as $number => $name)
                    <option value="{{ $number }}" @selected((int) now()->format('n') === $number)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label>Tahun
            <select name="year">
                @foreach ($years as $year)
                    <option value="{{ $year }}" @selected((int) now()->format('Y') === $year)>{{ $year }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-primary support-card-action" type="submit">Unduh Report</button>
    </form>

    <section class="support-table-card">
        <form class="employee-table-toolbar" method="GET" action="{{ route($routePrefix.'.reports') }}">
            <div class="support-filter-menu">
                <button class="toolbar-control support-filter-trigger" type="button" data-support-filter-toggle aria-expanded="false">
                    <span>Filter</span>
                    <svg class="icon"><use href="#icon-filter"></use></svg>
                </button>
                <div class="support-filter-panel" data-support-filter-panel hidden>
                    <strong>Filter</strong>
                    <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" aria-label="Tanggal">
                    <input type="text" name="staff" value="{{ $filters['staff'] ?? '' }}" placeholder="Nama Staff">
                    <input type="text" name="hotel" value="{{ $filters['hotel'] ?? '' }}" placeholder="Hotel">
                    <input type="text" name="activity" value="{{ $filters['activity'] ?? '' }}" placeholder="Kegiatan">
                    <input type="text" name="status" value="{{ $filters['status'] ?? '' }}" placeholder="Status">
                    <input type="date" name="created" value="{{ $filters['created'] ?? '' }}" aria-label="Dibuat Pada">
                    <div class="support-filter-actions">
                        <a href="{{ route($routePrefix.'.reports') }}">Reset</a>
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
            <label class="employee-search support-report-search">Cari
                <input type="search" aria-label="Cari report" data-table-search data-target="#supportReportRows">
            </label>
        </form>

        <div class="employee-table-wrap">
            <table class="employee-ticket-table support-table support-report-table">
                <colgroup>
                    <col class="report-col-no">
                    <col class="report-col-date">
                    <col class="report-col-user">
                    <col class="report-col-activity">
                    <col class="report-col-hotel">
                    <col class="report-col-status">
                    <col class="report-col-created">
                    <col class="report-col-actions">
                </colgroup>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>User</th>
                        <th>Kegiatan</th>
                        <th>Hotel</th>
                        <th>Status</th>
                        <th>Dibuat Pada</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="supportReportRows">
                    @forelse ($reports as $report)
                        <tr data-table-search-row>
                            <td>{{ ($reports->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="date-col">{{ $report['date'] }}</td>
                            <td>{{ $report['user'] }}</td>
                            <td class="text-long">{{ $report['activity'] }}</td>
                            <td>{{ $report['hotel'] }}</td>
                            <td><span class="table-status {{ $report['status'] === 'Selesai' ? 'done' : 'process' }}">{{ $report['status'] }}</span></td>
                            <td class="date-col">{{ $report['created'] }}</td>
                            <td>
                                <div class="support-row-actions">
                                    <a class="table-icon-btn light" href="{{ route($routePrefix.'.reports.show', $report['id']) }}" title="Lihat"><svg class="icon"><use href="#icon-eye"></use></svg></a>
                                    <a class="table-icon-btn light" href="{{ route($routePrefix.'.reports.edit', $report['id']) }}" title="Edit"><svg class="icon"><use href="#icon-edit"></use></svg></a>
                                    <form method="POST" action="{{ route($routePrefix.'.reports.destroy', $report['id']) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="table-icon-btn light" type="submit" title="Hapus" data-confirm data-confirm-title="Hapus Report" data-confirm-message="konfirmasi hapus report ini?" data-confirm-yes="Ya" data-confirm-no="Tidak"><svg class="icon"><use href="#icon-trash"></use></svg></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="support-empty-row">Belum ada report harian.</td>
                        </tr>
                    @endforelse
                    <tr class="support-empty-row" data-table-search-empty hidden>
                        <td colspan="8">Report tidak ditemukan.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="employee-pagination">
            <span>Show {{ $reports->firstItem() ?? 0 }} - {{ $reports->lastItem() ?? 0 }} of {{ $reports->total() }} Entries</span>
            <div class="page-arrows">
                @if ($reports->onFirstPage())
                    <button type="button" aria-label="Sebelumnya" disabled><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></button>
                @else
                    <a href="{{ $reports->previousPageUrl() }}" aria-label="Sebelumnya"><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></a>
                @endif
                <span>{{ $reports->currentPage() }}</span>
                @if ($reports->hasMorePages())
                    <a href="{{ $reports->nextPageUrl() }}" aria-label="Berikutnya"><svg class="icon"><use href="#icon-chevron"></use></svg></a>
                @else
                    <button type="button" aria-label="Berikutnya" disabled><svg class="icon"><use href="#icon-chevron"></use></svg></button>
                @endif
            </div>
        </div>
    </section>
@endsection

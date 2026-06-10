@extends('layouts.support', ['pageTitle' => 'Kelola Perangkat', 'activeMenu' => 'devices'])

@section('content')
    <div class="support-page-header">
        <div>
            <h2>Kelola Perangkat</h2>
            <p>Inventaris perangkat kerja karyawan dan catatan kondisinya.</p>
        </div>
    </div>

    <div class="support-outside-actions">
        <a class="btn btn-primary support-card-action" href="{{ route($routePrefix.'.devices.create') }}">Tambah Perangkat</a>
    </div>

    <section class="support-table-card">
        <form class="employee-table-toolbar" method="GET" action="{{ route($routePrefix.'.devices') }}">
            <div class="support-filter-menu">
                <button class="toolbar-control support-filter-trigger" type="button" data-support-filter-toggle aria-expanded="false">
                    <span>Filter</span>
                    <svg class="icon"><use href="#icon-filter"></use></svg>
                </button>
                <div class="support-filter-panel" data-support-filter-panel hidden>
                    <strong>Filter</strong>
                    <input type="text" name="staff" value="{{ $filters['staff'] ?? '' }}" placeholder="Nama Staff">
                    <input type="text" name="department" value="{{ $filters['department'] ?? '' }}" placeholder="Department">
                    <input type="text" name="hotel" value="{{ $filters['hotel'] ?? '' }}" placeholder="Hotel">
                    <input type="text" name="device" value="{{ $filters['device'] ?? '' }}" placeholder="Perangkat">
                    <input type="text" name="type" value="{{ $filters['type'] ?? '' }}" placeholder="Tipe">
                    <input type="text" name="status" value="{{ $filters['status'] ?? '' }}" placeholder="Status">
                    <div class="support-filter-actions">
                        <a href="{{ route($routePrefix.'.devices') }}">Reset</a>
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
            <label class="employee-search support-device-search">Cari
                <input type="search" aria-label="Cari perangkat" data-table-search data-target="#supportDeviceRows">
            </label>
        </form>

        <div class="employee-table-wrap">
            <table class="employee-ticket-table support-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tipe</th>
                        <th>Department</th>
                        <th>Staff</th>
                        <th>Model</th>
                        <th>Spesifikasi</th>
                        <th>Remarks</th>
                        <th>Hotel</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="supportDeviceRows">
                    @forelse ($devices as $device)
                        <tr data-table-search-row>
                            <td>{{ ($devices->firstItem() ?? 1) + $loop->index }}</td>
                            <td>{{ $device['type'] }}</td>
                            <td>{{ $device['department'] }}</td>
                            <td>{{ $device['staff'] }}</td>
                            <td>{{ $device['device_type'] }}</td>
                            <td class="text-long">{{ $device['spec'] }}</td>
                            <td class="text-long">{{ $device['remarks'] }}</td>
                            <td class="text-long">{{ $device['hotel'] }}</td>
                            <td><span class="device-status {{ $device['status'] === 'Aktif' ? 'active' : 'inactive' }}">{{ $device['status'] }}</span></td>
                            <td>
                                <div class="support-row-actions">
                                    <a class="table-icon-btn light" href="{{ route($routePrefix.'.devices.show', $device['id']) }}" title="Lihat"><svg class="icon"><use href="#icon-eye"></use></svg></a>
                                    <a class="table-icon-btn light" href="{{ route($routePrefix.'.devices.edit', $device['id']) }}" title="Edit"><svg class="icon"><use href="#icon-edit"></use></svg></a>
                                    <form method="POST" action="{{ route($routePrefix.'.devices.destroy', $device['id']) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="table-icon-btn light" type="submit" title="Hapus" data-confirm data-confirm-title="Hapus Perangkat" data-confirm-message="konfirmasi hapus perangkat ini?" data-confirm-yes="Ya" data-confirm-no="Tidak"><svg class="icon"><use href="#icon-trash"></use></svg></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="support-empty-row">Belum ada data perangkat.</td>
                        </tr>
                    @endforelse
                    <tr class="support-empty-row" data-table-search-empty hidden>
                        <td colspan="10">Perangkat tidak ditemukan.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="employee-pagination">
            <span>Show {{ $devices->firstItem() ?? 0 }} - {{ $devices->lastItem() ?? 0 }} of {{ $devices->total() }} Entries</span>
            <div class="page-arrows">
                @if ($devices->onFirstPage())
                    <button type="button" aria-label="Sebelumnya" disabled><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></button>
                @else
                    <a href="{{ $devices->previousPageUrl() }}" aria-label="Sebelumnya"><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></a>
                @endif
                <span>{{ $devices->currentPage() }}</span>
                @if ($devices->hasMorePages())
                    <a href="{{ $devices->nextPageUrl() }}" aria-label="Berikutnya"><svg class="icon"><use href="#icon-chevron"></use></svg></a>
                @else
                    <button type="button" aria-label="Berikutnya" disabled><svg class="icon"><use href="#icon-chevron"></use></svg></button>
                @endif
            </div>
        </div>
    </section>
@endsection

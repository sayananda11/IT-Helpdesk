@extends('layouts.support', ['pageTitle' => 'Kelola Access Point', 'activeMenu' => 'access-points'])

@section('content')
    <div class="support-page-header">
        <div>
            <h2>Kelola Access Point</h2>
            <p>Monitoring perangkat jaringan nirkabel di seluruh unit hotel.</p>
        </div>
    </div>

    <div class="support-outside-actions">
        <a class="btn btn-primary support-card-action" href="{{ route($routePrefix.'.access-points.create') }}">Tambah Access Point</a>
    </div>

    <section class="support-table-card access-point-table-card">
        <form class="employee-table-toolbar" method="GET" action="{{ route($routePrefix.'.access-points') }}">
            <label class="toolbar-control">Filter
                <select class="employee-mini-select access-point-hotel-filter" name="hotel" onchange="this.form.submit()">
                    <option value="all" @selected($selectedHotel === 'all')>Semua Hotel</option>
                    @foreach ($hotels as $hotel)
                        <option value="{{ $hotel }}" @selected($selectedHotel === $hotel)>{{ $hotel }}</option>
                    @endforeach
                </select>
                <svg class="icon"><use href="#icon-filter"></use></svg>
            </label>
            <label class="toolbar-control">Sortir
                <select class="employee-mini-select" name="sort" onchange="this.form.submit()">
                    <option value="newest" @selected(($sort ?? 'newest') === 'newest')>Terbaru</option>
                    <option value="oldest" @selected(($sort ?? 'newest') === 'oldest')>Terlama</option>
                </select>
            </label>
            <label class="employee-search access-point-search">Cari
                <input type="search" name="search" value="{{ $search }}" aria-label="Cari access point" data-table-search data-target="#supportAccessPointRows">
            </label>
        </form>

        <div class="employee-table-wrap">
            <table class="employee-ticket-table support-table access-point-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th class="ap-hotel-col">Hotel</th>
                        <th>Nama</th>
                        <th>MAC Address</th>
                        <th class="ap-brand-col">Brand / Tipe</th>
                        <th>Posisi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="supportAccessPointRows">
                    @forelse ($accessPoints as $accessPoint)
                        <tr data-table-search-row>
                            <td>{{ ($accessPoints->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="text-long ap-hotel-col">{{ $accessPoint['hotel'] }}</td>
                            <td>{{ $accessPoint['name'] }}</td>
                            <td>{{ $accessPoint['mac'] }}</td>
                            <td class="text-long ap-brand-col">{{ $accessPoint['brand'] }} {{ $accessPoint['type'] }}</td>
                            <td class="text-long">{{ $accessPoint['position'] }}</td>
                            <td><span class="table-status {{ $accessPoint['status'] === 'Online' ? 'done' : 'cancel' }}">{{ $accessPoint['status'] }}</span></td>
                            <td>
                                <div class="support-row-actions">
                                    <a class="table-icon-btn light" href="{{ route($routePrefix.'.access-points.show', $accessPoint['id']) }}" title="Lihat"><svg class="icon"><use href="#icon-eye"></use></svg></a>
                                    <a class="table-icon-btn light" href="{{ route($routePrefix.'.access-points.edit', $accessPoint['id']) }}" title="Edit"><svg class="icon"><use href="#icon-edit"></use></svg></a>
                                    <form method="POST" action="{{ route($routePrefix.'.access-points.destroy', $accessPoint['id']) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="table-icon-btn light" type="submit" title="Hapus" data-confirm data-confirm-title="Hapus Access Point" data-confirm-message="konfirmasi hapus access point ini?" data-confirm-yes="Ya" data-confirm-no="Tidak"><svg class="icon"><use href="#icon-trash"></use></svg></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="support-empty-row" colspan="8">Access point tidak ditemukan.</td>
                        </tr>
                    @endforelse
                    <tr class="support-empty-row" data-table-search-empty hidden>
                        <td colspan="8">Access point tidak ditemukan.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="employee-pagination">
            <span>Show {{ $accessPoints->firstItem() ?? 0 }} - {{ $accessPoints->lastItem() ?? 0 }} of {{ $accessPoints->total() }} Entries</span>
            <div class="page-arrows">
                @if ($accessPoints->onFirstPage())
                    <button type="button" aria-label="Sebelumnya" disabled><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></button>
                @else
                    <a href="{{ $accessPoints->previousPageUrl() }}" aria-label="Sebelumnya"><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></a>
                @endif
                <span>{{ $accessPoints->currentPage() }}</span>
                @if ($accessPoints->hasMorePages())
                    <a href="{{ $accessPoints->nextPageUrl() }}" aria-label="Berikutnya"><svg class="icon"><use href="#icon-chevron"></use></svg></a>
                @else
                    <button type="button" aria-label="Berikutnya" disabled><svg class="icon"><use href="#icon-chevron"></use></svg></button>
                @endif
            </div>
        </div>
    </section>
@endsection

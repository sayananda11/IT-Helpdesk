@extends('layouts.support', ['pageTitle' => 'Kelola Hotel', 'activeMenu' => 'hotels'])

@section('content')
    <div class="support-page-header">
        <div>
            <h2>Kelola Hotel</h2>
            <p>Master data hotel untuk pilihan report, perangkat, sparepart, access point, dan akun.</p>
        </div>
    </div>

    <div class="support-outside-actions">
        <a class="btn btn-primary support-card-action" href="{{ route('manager.hotels.create') }}">Tambah Hotel</a>
    </div>

    <section class="support-table-card">
        <div class="employee-table-wrap">
            <table class="employee-ticket-table support-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Hotel</th>
                        <th>Alamat</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($hotels as $hotel)
                        <tr>
                            <td>{{ ($hotels->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="text-long">{{ $hotel->name }}</td>
                            <td class="text-long">{{ $hotel->address ?: '-' }}</td>
                            <td>
                                <span class="table-status {{ $hotel->is_active ? 'done' : 'process' }}">
                                    {{ $hotel->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="support-row-actions">
                                    <a class="table-icon-btn light" href="{{ route('manager.hotels.edit', $hotel) }}" title="Edit"><svg class="icon"><use href="#icon-edit"></use></svg></a>
                                    <form method="POST" action="{{ route('manager.hotels.destroy', $hotel) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="table-icon-btn light" type="submit" title="Hapus" data-confirm data-confirm-title="Hapus Hotel" data-confirm-message="konfirmasi hapus hotel ini?" data-confirm-yes="Ya" data-confirm-no="Tidak"><svg class="icon"><use href="#icon-trash"></use></svg></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="support-empty-row">Belum ada hotel.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="employee-pagination">
            <span>Show {{ $hotels->firstItem() ?? 0 }} - {{ $hotels->lastItem() ?? 0 }} of {{ $hotels->total() }} Entries</span>
            <div class="page-arrows">
                @if ($hotels->onFirstPage())
                    <button type="button" aria-label="Sebelumnya" disabled><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></button>
                @else
                    <a href="{{ $hotels->previousPageUrl() }}" aria-label="Sebelumnya"><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></a>
                @endif
                <span>{{ $hotels->currentPage() }}</span>
                @if ($hotels->hasMorePages())
                    <a href="{{ $hotels->nextPageUrl() }}" aria-label="Berikutnya"><svg class="icon"><use href="#icon-chevron"></use></svg></a>
                @else
                    <button type="button" aria-label="Berikutnya" disabled><svg class="icon"><use href="#icon-chevron"></use></svg></button>
                @endif
            </div>
        </div>
    </section>
@endsection

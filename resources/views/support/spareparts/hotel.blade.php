@extends('layouts.support', ['pageTitle' => 'Kelola Sparepart', 'activeMenu' => 'spareparts'])

@section('content')
    <div class="support-page-header">
        <div>
            <h2>Kelola Sparepart</h2>
        </div>
    </div>

    <div class="support-outside-actions sparepart-actions-row">
        <a class="btn btn-dark support-card-action" href="{{ route($routePrefix.'.spareparts') }}">Kembali</a>
        <a class="btn btn-primary support-card-action" href="{{ route($routePrefix.'.spareparts.create', Str::slug($hotel)) }}">Tambah</a>
    </div>

    <section class="support-table-card sparepart-table-card">
        <div class="sparepart-card-toolbar">
            <div>
                <strong>{{ $hotel }}</strong>
            </div>
            <label class="employee-search sparepart-search">Cari
                <input type="search" aria-label="Cari sparepart" data-sparepart-search data-target="#sparepartStockRows">
            </label>
        </div>

        <div class="employee-table-wrap">
            <table class="employee-ticket-table support-table sparepart-stock-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Sparepart</th>
                        <th>Tipe</th>
                        <th>Jumlah</th>
                        <th>Satuan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="sparepartStockRows">
                    @foreach ($spareparts as $part)
                        <tr data-sparepart-row>
                            <td>{{ $loop->iteration }}</td>
                            <td class="text-long">{{ $part['name'] }}</td>
                            <td>{{ $part['type'] }}</td>
                            <td>{{ $part['stock'] }}</td>
                            <td>{{ $part['unit'] }}</td>
                            <td>
                                <div class="support-row-actions">
                                    <a class="table-icon-btn light" href="{{ route($routePrefix.'.spareparts.edit', [Str::slug($hotel), $part['id']]) }}" title="Edit"><svg class="icon"><use href="#icon-edit"></use></svg></a>
                                    <form method="POST" action="{{ route($routePrefix.'.spareparts.destroy', [Str::slug($hotel), $part['id']]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="table-icon-btn light" type="submit" title="Hapus" data-confirm data-confirm-title="Hapus Sparepart" data-confirm-message="konfirmasi hapus sparepart ini?" data-confirm-yes="Ya" data-confirm-no="Tidak"><svg class="icon"><use href="#icon-trash"></use></svg></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr class="support-empty-row" data-sparepart-empty hidden>
                        <td colspan="6">Sparepart tidak ditemukan.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="support-table-card sparepart-history-card">
        <div class="sparepart-history-header">
            <h3>History Perubahan Sparepart</h3>
        </div>

        <div class="employee-table-wrap">
            <table class="employee-ticket-table support-table sparepart-history-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Aktivitas</th>
                        <th>Nama Sparepart</th>
                        <th>Sebelum</th>
                        <th>Sesudah</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($histories as $history)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $history['date'] }}</td>
                            <td>{{ $history['activity'] }}</td>
                            <td class="text-long">{{ $history['sparepart'] }}</td>
                            <td class="text-long">{{ $history['before'] }}</td>
                            <td class="text-long">{{ $history['after'] }}</td>
                            <td>{{ $history['staff'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection

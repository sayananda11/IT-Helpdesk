@extends('layouts.support', ['pageTitle' => 'Kelola Sparepart', 'activeMenu' => 'spareparts'])

@section('content')
    <section class="support-sparepart-form-page">
        <h2>{{ $title }}</h2>
        <form id="supportSparepartForm" class="support-sparepart-card" method="POST" action="{{ $mode === 'edit' ? route($routePrefix.'.spareparts.update', [Str::slug($hotel), $sparepart['id']]) : route($routePrefix.'.spareparts.store', Str::slug($hotel)) }}">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif
            <div class="sparepart-form-grid">
                <label>Hotel<input type="text" name="hotel" value="{{ $hotel }}" readonly></label>
                <label>Nama Sparepart<input type="text" name="name" value="{{ $sparepart['name'] }}"></label>
                <label>Tipe<input type="text" name="type" value="{{ $sparepart['type'] }}"></label>
                <label>Satuan<input type="text" name="unit" value="{{ $sparepart['unit'] }}"></label>
                <label class="sparepart-qty">Jumlah
                    <span>
                        <button type="button" aria-label="Kurangi jumlah" data-qty-adjust="-1">-</button>
                        <input type="number" name="stock" value="{{ $sparepart['stock'] }}">
                        <button type="button" aria-label="Tambah jumlah" data-qty-adjust="1">+</button>
                    </span>
                </label>
            </div>
        </form>

        <div class="support-sparepart-actions">
            <a class="btn btn-dark employee-submit-large" href="{{ route($routePrefix.'.spareparts.hotel', Str::slug($hotel)) }}">Kembali</a>
            <button class="btn btn-primary employee-submit-large" type="submit" form="supportSparepartForm">{{ $mode === 'edit' ? 'Simpan' : 'Tambah' }}</button>
        </div>
    </section>
@endsection

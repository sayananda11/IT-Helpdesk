@extends('layouts.support', ['pageTitle' => 'Kelola Access Point', 'activeMenu' => 'access-points'])

@section('content')
    @php($isShow = $mode === 'show')

    <section class="support-access-point-form-page">
        <h2>{{ $title }}</h2>
        <form id="supportAccessPointForm" class="support-access-point-card" method="POST" action="{{ $mode === 'edit' ? route($routePrefix.'.access-points.update', $accessPoint['id']) : route($routePrefix.'.access-points.store') }}">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif
            <div class="access-point-form-grid">
                <label>Hotel
                    @if ($isShow)
                        <input type="text" name="hotel" value="{{ $accessPoint['hotel'] }}" readonly>
                    @else
                        <select name="hotel">
                            <option value="">Pilih Hotel</option>
                            @foreach ($hotels as $hotel)
                                <option value="{{ $hotel }}" @selected($accessPoint['hotel'] === $hotel)>{{ $hotel }}</option>
                            @endforeach
                        </select>
                    @endif
                </label>
                <label>Nama<input type="text" name="name" value="{{ $accessPoint['name'] }}" @readonly($isShow)></label>
                <label>Brand<input type="text" name="brand" value="{{ $accessPoint['brand'] }}" @readonly($isShow)></label>
                <label>Tipe<input type="text" name="type" value="{{ $accessPoint['type'] }}" @readonly($isShow)></label>
                <label>Mac Address<input type="text" name="mac" value="{{ $accessPoint['mac'] }}" @readonly($isShow)></label>
                <label>Posisi<input type="text" name="position" value="{{ $accessPoint['position'] }}" @readonly($isShow)></label>
                <label>Performa<input type="text" name="performance" value="{{ $accessPoint['performance'] }}" @readonly($isShow)></label>
                <label>Status
                    @if ($isShow)
                        <input class="access-point-status-value {{ strtolower($accessPoint['status']) === 'online' ? 'online' : 'offline' }}" type="text" name="status" value="{{ $accessPoint['status'] }}" readonly>
                    @else
                        <select class="access-point-status-select" name="status" data-status-select>
                            <option value="Online" @selected($accessPoint['status'] === 'Online')>Online</option>
                            <option value="Offline" @selected($accessPoint['status'] === 'Offline')>Offline</option>
                        </select>
                    @endif
                </label>
                <label>Tanggal Pembelian
                    <input type="text" name="purchase_date" value="{{ $accessPoint['purchase_date'] }}" list="accessPointPurchaseDateOptions" placeholder="dd - mm - yyyy / PRE-OPENING / PINJAM ..." @readonly($isShow)>
                    @unless ($isShow)
                        <datalist id="accessPointPurchaseDateOptions">
                            <option value="PRE-OPENING"></option>
                            <option value="PINJAM DI HOTEL LAIN"></option>
                            @foreach ($hotels as $hotel)
                                <option value="PINJAM {{ Str::upper($hotel) }}"></option>
                            @endforeach
                        </datalist>
                    @endunless
                </label>
                <label class="access-point-notes">Catatan<textarea name="notes" rows="4" @readonly($isShow)>{{ $accessPoint['notes'] }}</textarea></label>
            </div>

            <div class="support-access-point-actions">
                <a class="btn btn-dark employee-submit-large" href="{{ route($routePrefix.'.access-points') }}">Kembali</a>
                @if (! $isShow)
                    <button class="btn btn-primary employee-submit-large" type="submit">{{ $mode === 'edit' ? 'Simpan' : 'Tambah' }}</button>
                @endif
            </div>
        </form>
    </section>
@endsection

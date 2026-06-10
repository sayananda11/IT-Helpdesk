@extends('layouts.support', ['pageTitle' => 'Kelola Sparepart', 'activeMenu' => 'spareparts'])

@section('content')
    <div class="support-page-header">
        <div>
            <h2>Kelola Sparepart</h2>
            <p>Pilih hotel untuk melihat kebutuhan dan stok sparepart operasional.</p>
        </div>
    </div>

    <section class="support-panel support-hotel-panel">
        <div class="support-hotel-list">
            @foreach ($hotels as $hotel)
                <a class="support-hotel-row" href="{{ route($routePrefix.'.spareparts.hotel', Str::slug($hotel)) }}">
                    <span>{{ $hotel }}</span>
                    <span class="support-eye-frame"><svg class="icon"><use href="#icon-eye"></use></svg></span>
                </a>
            @endforeach
        </div>
    </section>
@endsection

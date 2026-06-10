@extends('layouts.support', ['pageTitle' => 'Kelola Hotel', 'activeMenu' => 'hotels'])

@section('content')
    @php($field = fn (string $key) => old($key, $hotel[$key] ?? ''))
    @php($status = (string) old('is_active', ($hotel['is_active'] ?? true) ? '1' : '0'))

    <section class="support-account-form-page">
        <h2>{{ $title }}</h2>
        <form id="managerHotelForm" class="support-account-card" method="POST" action="{{ $mode === 'edit' ? route('manager.hotels.update', $hotel['id']) : route('manager.hotels.store') }}">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif
            <div class="account-form-grid">
                <div class="account-form-column">
                    <label>Nama Hotel<input type="text" name="name" value="{{ $field('name') }}" required></label>
                    <label>Alamat<textarea name="address" rows="4">{{ $field('address') }}</textarea></label>
                </div>
                <div class="account-form-column">
                    <label>Status
                        <select name="is_active" required>
                            <option value="1" @selected($status === '1')>Aktif</option>
                            <option value="0" @selected($status === '0')>Nonaktif</option>
                        </select>
                    </label>
                </div>
            </div>
        </form>

        <div class="support-account-actions">
            <a class="btn btn-dark employee-submit-large" href="{{ route('manager.hotels') }}">Kembali</a>
            <button class="btn btn-primary employee-submit-large" type="submit" form="managerHotelForm">{{ $mode === 'edit' ? 'Simpan' : 'Tambah Hotel' }}</button>
        </div>
    </section>
@endsection

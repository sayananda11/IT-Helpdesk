@extends('layouts.support', ['pageTitle' => 'Kelola Perangkat', 'activeMenu' => 'devices'])

@section('content')
    @php($isShow = $mode === 'show')
    @php($field = fn (string $key) => old($key, $device[$key] ?? ''))

    <section class="support-device-form-page">
        <h2>{{ $title }}</h2>
        <form id="supportDeviceForm" class="support-device-card" method="POST" action="{{ $mode === 'edit' ? route($routePrefix.'.devices.update', $device['id']) : route($routePrefix.'.devices.store') }}">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif
            <div class="device-form-sections">
                <fieldset class="device-form-section">
                    <legend>Identitas</legend>
                    <div class="device-form-grid identity">
                        <label>Hotel
                            @if ($isShow)
                                <input type="text" name="hotel" value="{{ $field('hotel') }}" readonly>
                            @else
                                <select name="hotel">
                                    <option value="">Pilih Hotel</option>
                                    @foreach ($hotels as $hotel)
                                        <option value="{{ $hotel }}" @selected($field('hotel') === $hotel)>{{ $hotel }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </label>
                        <label>Nama Staff<input type="text" name="staff" value="{{ $field('staff') }}" @readonly($isShow)></label>
                        <label>Department<input type="text" name="department" value="{{ $field('department') }}" @readonly($isShow)></label>
                    </div>
                </fieldset>

                <fieldset class="device-form-section">
                    <legend>Detail Perangkat</legend>
                    <div class="device-form-grid device">
                        <label>Tipe Perangkat<input type="text" name="device_type" value="{{ $field('device_type') }}" @readonly($isShow)></label>
                        <label>Model<input type="text" name="model" value="{{ $field('model') }}" @readonly($isShow)></label>
                        <label>Status
                            @if ($isShow)
                                <input type="text" name="status" value="{{ $field('status') }}" readonly>
                            @else
                                <select name="status" required>
                                    <option value="Aktif" @selected($field('status') === 'Aktif')>Aktif</option>
                                    <option value="Tidak Aktif" @selected($field('status') === 'Tidak Aktif')>Tidak Aktif</option>
                                </select>
                            @endif
                        </label>
                        <label>Keyboard<input type="text" name="keyboard" value="{{ $field('keyboard') }}" @readonly($isShow)></label>
                        <label>Monitor<input type="text" name="monitor" value="{{ $field('monitor') }}" @readonly($isShow)></label>
                        <label>Mouse<input type="text" name="mouse" value="{{ $field('mouse') }}" @readonly($isShow)></label>
                        <label>Printer<input type="text" name="printer" value="{{ $field('printer') }}" @readonly($isShow)></label>
                        <label class="device-form-wide">Spesifikasi<textarea name="spec" rows="3" @readonly($isShow)>{{ $field('spec') }}</textarea></label>
                    </div>
                </fieldset>

                <fieldset class="device-form-section">
                    <legend>Remarks</legend>
                    <label class="device-form-remarks">Remarks<textarea name="remarks" rows="3" @readonly($isShow)>{{ $field('remarks') }}</textarea></label>
                </fieldset>
            </div>
        </form>

        <div class="support-device-actions">
            <a class="btn btn-dark employee-submit-large" href="{{ route($routePrefix.'.devices') }}">Kembali</a>
            @if (! $isShow)
                <button class="btn btn-primary employee-submit-large" type="submit" form="supportDeviceForm">{{ $mode === 'edit' ? 'Simpan' : 'Tambah' }}</button>
            @endif
        </div>
    </section>
@endsection

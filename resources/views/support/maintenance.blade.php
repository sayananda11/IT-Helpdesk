@extends('layouts.support', ['pageTitle' => 'Maintenance Perangkat', 'activeMenu' => 'maintenance'])

@section('content')
    <div class="support-page-header">
        <div>
            <h2>Maintenance Perangkat</h2>
            <p>Pilih hotel, pilih perangkat, lalu lengkapi catatan maintenance perangkat.</p>
        </div>
    </div>

    <section class="support-panel maintenance-panel" data-maintenance-root>
        <div class="maintenance-picker" data-maintenance-picker>
            <div class="maintenance-heading">
                <strong>Maintenance Perangkat</strong>
                <select class="support-select compact" aria-label="Pilih hotel" data-maintenance-hotel>
                    @foreach ($hotels as $hotel)
                        <option value="{{ $hotel }}" @selected($loop->first)>{{ $hotel }}</option>
                    @endforeach
                </select>
                <label class="maintenance-search">Cari
                    <input type="search" aria-label="Cari maintenance perangkat" data-maintenance-search>
                </label>
            </div>

            <div class="maintenance-device-list" data-maintenance-list>
                @foreach ($hotels as $hotelName)
                    @php($hotelDevices = $devices->where('hotel', $hotelName))
                    <div class="maintenance-hotel-group" data-maintenance-hotel-group="{{ $hotelName }}">
                        <div class="maintenance-hotel-title">
                            <strong>{{ $hotelName }}</strong>
                            <span>{{ $hotelDevices->count() }} perangkat</span>
                        </div>
                        @forelse ($hotelDevices as $device)
                            @php($payload = [
                                'id' => $device->id,
                                'hotel' => $device->hotel,
                                'department' => $device->department,
                                'staff' => $device->staff,
                                'device_type' => $device->device_type,
                                'model' => $device->model,
                                'keyboard' => $device->keyboard,
                                'monitor' => $device->monitor,
                                'status' => $device->status === 'Tidak Aktif' ? 'Tidak Aktif' : 'Aktif',
                                'mouse' => $device->mouse,
                                'printer' => $device->printer,
                                'ups' => $device->ups,
                                'spec' => $device->spec,
                                'remarks' => $device->remarks,
                            ])
                            <button class="maintenance-device-option" type="button" data-maintenance-device="{{ $device->device_type }} - {{ $device->staff }}" data-maintenance-hotel-value="{{ $device->hotel }}" data-maintenance-payload='@json($payload)'>
                                <span class="maintenance-device-main">
                                    <strong>{{ $device->device_type ?: 'Perangkat' }}</strong>
                                    <small>{{ $device->department ?: '-' }} - {{ $device->model ?: '-' }}</small>
                                </span>
                                <span class="maintenance-device-staff">{{ $device->staff ?: '-' }}</span>
                                <svg class="icon"><use href="#icon-device"></use></svg>
                            </button>
                        @empty
                            <div class="maintenance-device-empty">Belum ada perangkat untuk hotel ini.</div>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </div>

        <form id="supportMaintenanceForm" class="maintenance-form" method="POST" action="{{ route($routePrefix.'.maintenance.store') }}" data-maintenance-form hidden>
            @csrf
            <input type="hidden" name="device_inventory_id" data-maintenance-field="id">
            <input type="hidden" name="maintenance_date" value="{{ now()->toDateString() }}">
            <input type="hidden" name="ups" data-maintenance-field="ups">
            <h3 data-maintenance-title>Pc - Sales</h3>
            <div class="device-form-sections">
                <fieldset class="device-form-section">
                    <legend>Identitas</legend>
                    <div class="device-form-grid identity">
                        <label>Hotel
                            <select name="hotel" data-maintenance-field="hotel">
                                @foreach ($hotels as $hotel)
                                    <option value="{{ $hotel }}">{{ $hotel }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Nama Staff<input type="text" name="staff" data-maintenance-field="staff"></label>
                        <label>Department<input type="text" name="department" data-maintenance-field="department"></label>
                    </div>
                </fieldset>

                <fieldset class="device-form-section">
                    <legend>Detail Perangkat</legend>
                    <div class="device-form-grid device">
                        <label>Tipe Perangkat<input type="text" name="device_type" data-maintenance-field="device_type"></label>
                        <label>Model<input type="text" name="model" data-maintenance-field="model"></label>
                        <label>Status
                            <select name="status" data-maintenance-field="status">
                                <option value="Aktif">Aktif</option>
                                <option value="Tidak Aktif">Tidak Aktif</option>
                            </select>
                        </label>
                        <label>Keyboard<input type="text" name="keyboard" data-maintenance-field="keyboard"></label>
                        <label>Monitor<input type="text" name="monitor" data-maintenance-field="monitor"></label>
                        <label>Mouse<input type="text" name="mouse" data-maintenance-field="mouse"></label>
                        <label>Printer<input type="text" name="printer" data-maintenance-field="printer"></label>
                        <label class="device-form-wide">Spesifikasi<textarea name="spec" rows="3" data-maintenance-field="spec"></textarea></label>
                    </div>
                </fieldset>

                <fieldset class="device-form-section">
                    <legend>Remarks</legend>
                    <label class="device-form-remarks">Remarks<textarea name="remarks" rows="3" data-maintenance-field="remarks"></textarea></label>
                </fieldset>
            </div>
            <div class="maintenance-actions">
                <a class="btn btn-dark employee-submit-large maintenance-back-btn" href="{{ route($routePrefix.'.maintenance') }}" data-maintenance-back>Kembali</a>
                <div class="maintenance-actions-right">
                    <button class="table-icon-btn light maintenance-sparepart-btn" type="button" title="Gunakan Sparepart" data-maintenance-sparepart>
                        <svg class="icon"><use href="#icon-sparepart"></use></svg>
                    </button>
                    <div class="maintenance-sparepart-picked" data-maintenance-sparepart-picked hidden></div>
                    <button class="btn btn-primary support-card-action" type="submit">Simpan</button>
                </div>
            </div>
        </form>
    </section>

    <div class="maintenance-sparepart-overlay" data-maintenance-sparepart-panel hidden>
        <div class="maintenance-sparepart-modal" role="dialog" aria-modal="true" aria-labelledby="maintenanceSparepartTitle">
            <h3 id="maintenanceSparepartTitle">Gunakan Sparepart</h3>
            <select aria-label="Pilih hotel" data-maintenance-sparepart-hotel>
                @foreach ($hotels as $hotel)
                    <option>{{ $hotel }}</option>
                @endforeach
            </select>
            <label>Cari<input type="search" data-maintenance-sparepart-search></label>
            <div class="maintenance-sparepart-list">
                @foreach ($spareparts as $part)
                    @php($stockEmpty = (int) $part->stock < 1)
                    <div @class(['is-stock-empty' => $stockEmpty]) data-maintenance-sparepart-row data-sparepart-id="{{ $part->id }}" data-name="{{ $part->name }}" data-unit="{{ $part->unit }}" data-hotel="{{ $part->hotel }}">
                        <span>{{ $part->name }} <small>Stok {{ $part->stock }} {{ $part->unit }}</small></span>
                        <button type="button" @disabled($stockEmpty) data-maintenance-sparepart-step="-1">-</button>
                        <input form="supportMaintenanceForm" type="number" name="spareparts[{{ $part->id }}]" value="0" min="0" max="{{ $part->stock }}" @disabled($stockEmpty)>
                        <button type="button" @disabled($stockEmpty) data-maintenance-sparepart-step="1">+</button>
                    </div>
                @endforeach
            </div>
            <div class="maintenance-sparepart-actions">
                <button type="button" data-maintenance-sparepart-close>Kembali</button>
                <button type="button" data-maintenance-sparepart-use disabled>Gunakan</button>
            </div>
        </div>
    </div>
@endsection

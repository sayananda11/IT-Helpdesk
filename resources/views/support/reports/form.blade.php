@extends('layouts.support', ['pageTitle' => 'Report Harian', 'activeMenu' => 'reports'])

@section('content')
    @php($isShow = $mode === 'show')

    <section class="support-report-form-page">
        <h2>{{ $title }}</h2>
        @if ($routePrefix === 'manager' && ! $isShow)
            <form class="support-activity-manager report-form-activity-manager" method="POST" action="{{ route('manager.reports.activities.store') }}">
                @csrf
                <label>Tambah Daftar Kegiatan
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama kegiatan report" required>
                </label>
                <button class="btn btn-primary support-card-action" type="submit">Tambah Kegiatan</button>
            </form>
        @endif
        <form id="supportReportForm" class="support-report-card" method="POST" action="{{ $mode === 'edit' ? route($routePrefix.'.reports.update', $report['id']) : route($routePrefix.'.reports.store') }}">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif
            <div class="form-grid two-col">
                <label>Hotel
                    @if ($isShow)
                        <input type="text" name="hotel" value="{{ $report['hotel'] }}" readonly>
                    @else
                        <select name="hotel">
                            <option value="">Pilih Hotel</option>
                            @foreach ($hotels as $hotel)
                                <option value="{{ $hotel }}" @selected($report['hotel'] === $hotel)>{{ $hotel }}</option>
                            @endforeach
                        </select>
                    @endif
                </label>
                <label>Tanggal<input type="date" name="work_date" value="{{ $report['work_date'] ?? now()->toDateString() }}" @readonly($isShow)></label>
                <label>Status
                    @if ($isShow)
                        <input type="text" name="status" value="{{ $report['status'] }}" readonly>
                    @else
                        <select name="status">
                            <option value="Selesai" @selected($report['status'] === 'Selesai')>Selesai</option>
                            <option value="Proses" @selected($report['status'] === 'Proses')>Proses</option>
                            <option value="Tertunda" @selected($report['status'] === 'Tertunda')>Tertunda</option>
                        </select>
                    @endif
                </label>
                <label>Kegiatan
                    @if ($isShow)
                        <input type="text" value="{{ $report['activity'] }}" readonly>
                    @else
                        <select name="activity" data-activity-select>
                            @foreach ($activities as $activity)
                                <option value="{{ $activity }}" @selected(old('activity', $report['activity']) === $activity)>{{ $activity }}</option>
                            @endforeach
                        </select>
                    @endif
                </label>
            </div>
            <label>Keterangan<textarea name="description" rows="7" @readonly($isShow)>{{ $report['description'] }}</textarea></label>
        </form>

        <div class="support-report-actions">
            <a class="btn btn-dark employee-submit-large" href="{{ route($routePrefix.'.reports') }}">Kembali</a>
            @if (! $isShow)
                <button class="btn btn-primary employee-submit-large" type="submit" form="supportReportForm">{{ $mode === 'edit' ? 'Simpan' : 'Buat Report' }}</button>
            @endif
        </div>
    </section>
@endsection

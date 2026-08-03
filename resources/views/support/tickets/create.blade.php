@extends('layouts.support', ['pageTitle' => 'Buat Tiket', 'activeMenu' => 'tickets'])

@section('content')
    <section class="employee-form-page support-ticket-form-page">
        @php($isManager = auth()->user()?->role === 'manager')
        <h2>Buat Tiket</h2>
        @if ($isManager)
            <form class="support-activity-manager report-form-activity-manager" method="POST" action="{{ route('manager.tickets.report-categories.store') }}">
                @csrf
                <label>Tambah Pilihan Laporan
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama laporan tiket" required>
                </label>
                <label>Prioritas
                    <select name="priority" required>
                        @foreach (\App\Models\Ticket::PRIORITIES as $code => $priority)
                            <option value="{{ $code }}" @selected(old('priority') === $code)>{{ $priority['label'] }} - {{ $priority['sla'] }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="btn btn-primary support-card-action" type="submit">Tambah</button>
            </form>
        @endif
        <form id="supportCreateTicketForm" class="employee-form-card" method="POST" action="{{ route($routePrefix.'.tickets.store') }}">
            @csrf
            <div class="form-grid two-col ticket-create-info">
                <label>Hotel<select name="hotel" required>
                    @foreach ($hotels as $hotel)
                        <option @selected(old('hotel') === $hotel)>{{ $hotel }}</option>
                    @endforeach
                </select></label>
                <label>Pembuat<input type="text" name="creator" value="{{ auth()->user()->name }}" readonly></label>
                <label>Department<input type="text" name="department" value="{{ auth()->user()->department }}" readonly></label>
                <label>Tanggal<input type="date" name="reported_at" value="{{ old('reported_at', now()->toDateString()) }}" required></label>
            </div>
            <div class="ticket-create-issue">
                <label>Laporan
                    <select name="report" required>
                        @foreach ($reportCategories as $category)
                            <option value="{{ $category['name'] }}" @selected(old('report') === $category['name'])>
                                {{ $category['name'] }} - {{ $category['priority_label'] }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>Deskripsi<textarea name="description" rows="8" required>{{ old('description') }}</textarea></label>
            </div>
        </form>
        <div class="employee-form-actions split">
            <a class="btn btn-dark employee-submit-large" href="{{ route($routePrefix.'.tickets.index') }}">Kembali</a>
            <button class="btn btn-primary employee-submit-large" type="submit" form="supportCreateTicketForm">Buat Tiket</button>
        </div>
    </section>
@endsection

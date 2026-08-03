@extends('layouts.employee', ['pageTitle' => 'Dashboard / Overview', 'activeMenu' => 'tickets'])

@section('content')
    <section class="employee-form-page">
        <div class="support-page-header employee-feature-header">
            <div>
                <h2>Buat Tiket</h2>
                <p>Isi laporan dan deskripsi masalah agar Tim IT dapat menindaklanjuti tiket.</p>
            </div>
        </div>
        <form id="createTicketForm" class="employee-form-card" method="POST" action="{{ route('employee.tickets.store') }}">
            @csrf
            <div class="form-grid two-col ticket-create-info">
                <label>Hotel<input type="text" name="hotel" value="{{ auth()->user()->hotel_unit }}" readonly required></label>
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
            <a class="btn btn-dark employee-submit-large" href="{{ route('employee.tickets.index') }}">Kembali</a>
            <button class="btn btn-primary employee-submit-large" type="submit" form="createTicketForm">Buat Tiket</button>
        </div>
    </section>
@endsection

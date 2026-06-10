@extends('layouts.support', ['pageTitle' => 'Kelola Akun', 'activeMenu' => 'accounts'])

@section('content')
    @php($isShow = $mode === 'show')
    @php($field = fn (string $key) => old($key, $account[$key] ?? ''))

    <section class="support-account-form-page">
        <h2>{{ $title }}</h2>
        <form id="managerAccountForm" class="support-account-card" method="POST" action="{{ $mode === 'edit' ? route('manager.accounts.update', $account['id']) : route('manager.accounts.store') }}">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif
            <div class="account-form-grid">
                <div class="account-form-column">
                    <label>Nama Staff<input type="text" name="name" value="{{ $field('name') }}" @readonly($isShow) required></label>
                    <label>Role
                        @if ($isShow)
                            <input type="text" value="{{ ['employee' => 'Karyawan', 'support' => 'IT Support'][$field('role')] ?? $field('role') }}" readonly>
                        @else
                            <select name="role" data-account-role-select>
                                <option value="employee" @selected($field('role') === 'employee')>Karyawan</option>
                                <option value="support" @selected($field('role') === 'support')>IT Support</option>
                            </select>
                        @endif
                    </label>
                    <label>Department<input type="text" name="department" value="{{ $field('department') }}" data-account-department @readonly($isShow)></label>
                    <label data-account-hotel-field>Hotel
                        @if ($isShow)
                            <input type="text" name="hotel_unit" value="{{ $field('hotel_unit') }}" readonly>
                        @else
                            <select name="hotel_unit" data-account-hotel-select required>
                                <option value="">Pilih Hotel</option>
                                @foreach ($hotels as $hotel)
                                    <option value="{{ $hotel }}" @selected($field('hotel_unit') === $hotel)>{{ $hotel }}</option>
                                @endforeach
                            </select>
                            <input type="text" value="Waringin Hospitality" data-account-support-hotel readonly hidden>
                        @endif
                    </label>
                </div>
                <div class="account-form-column">
                    <label>Email<input type="email" name="email" value="{{ $field('email') }}" @readonly($isShow) required></label>
                    <label>Password
                        <div class="password-field">
                            <input type="password" name="password" placeholder="{{ $isShow ? 'Tidak ditampilkan' : ($mode === 'edit' ? 'Kosongkan jika tidak diubah' : '') }}" @readonly($isShow) @required($mode === 'create')>
                            @unless ($isShow)
                                <button class="password-toggle" type="button" data-password-toggle aria-label="Tampilkan password" title="Tampilkan password"><svg class="icon"><use href="#icon-eye"></use></svg></button>
                            @endunless
                        </div>
                    </label>
                </div>
            </div>
        </form>

        <div class="support-account-actions">
            <a class="btn btn-dark employee-submit-large" href="{{ route('manager.accounts') }}">Kembali</a>
            @if (! $isShow)
                <button class="btn btn-primary employee-submit-large" type="submit" form="managerAccountForm">{{ $mode === 'edit' ? 'Simpan' : 'Tambah Pengguna' }}</button>
            @endif
        </div>
    </section>
@endsection

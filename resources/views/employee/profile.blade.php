@extends('layouts.employee', ['pageTitle' => 'Profil', 'activeMenu' => 'profile'])

@section('content')
    <section class="employee-profile-page">
        <div class="support-page-header employee-feature-header">
            <div>
                <h2>Profil</h2>
                <p>Perbarui data akun, foto profil, email, department, hotel, dan password.</p>
            </div>
        </div>

        <div class="profile-hero">
            <div class="profile-photo">@include('partials.profile-avatar', ['user' => $user, 'fallback' => 'icon'])</div>
            <label class="profile-photo-action" for="employeeProfilePhoto" data-profile-photo-action hidden>
                Ganti Foto Profil
                <svg class="icon"><use href="#icon-edit"></use></svg>
            </label>
            <span class="profile-photo-status {{ session('profile_photo_updated') ? 'is-success js-flash' : '' }}" data-profile-photo-status @if (! session('profile_photo_updated')) hidden @endif>
                {{ session('profile_photo_updated') ? 'Foto profil berhasil diperbarui.' : '' }}
            </span>
        </div>

        <form id="employeeProfileForm" class="profile-card" method="POST" action="{{ route('employee.profile.update') }}" enctype="multipart/form-data" data-profile-form data-profile-editing="{{ $errors->any() ? 'true' : 'false' }}">
            @csrf
            @method('PATCH')
            <input id="employeeProfilePhoto" class="profile-photo-input" type="file" name="profile_photo" accept="image/png,image/jpeg,image/jpg,image/webp" data-profile-photo-input disabled>
            <div class="form-grid two-col">
                <label>Nama<div class="editable-field"><input name="name" type="text" value="{{ old('name', $user->name) }}" data-profile-input @readonly(! $errors->any())></div></label>
                <label>Password
                    <div class="editable-field password-field">
                        <input name="password" type="password" placeholder="Kosongkan jika tidak diubah" data-profile-input @readonly(! $errors->any())>
                        <button class="password-toggle" type="button" data-password-toggle aria-label="Tampilkan password" title="Tampilkan password"><svg class="icon"><use href="#icon-eye"></use></svg></button>
                    </div>
                </label>
                <label>Department<div class="editable-field"><input name="department" type="text" value="{{ old('department', $user->department) }}" data-profile-input @readonly(! $errors->any())></div></label>
                <label>Email<div class="editable-field"><input name="email" type="email" value="{{ old('email', $user->email) }}" data-profile-input @readonly(! $errors->any())></div></label>
                <label>Hotel<div class="editable-field"><input name="hotel_unit" type="text" value="{{ old('hotel_unit', $user->hotel_unit) }}" data-profile-input @readonly(! $errors->any())></div></label>
            </div>
        </form>
        <div class="profile-actions">
            <button class="btn btn-primary employee-submit-large" type="button" data-profile-edit>Edit</button>
            <a class="btn btn-dark employee-submit-large" href="{{ route('employee.profile') }}" data-profile-cancel hidden>Batal</a>
            <button class="btn btn-primary employee-submit-large" type="submit" form="employeeProfileForm" data-profile-save hidden data-confirm data-confirm-title="Ingin Menyimpan Perubahan?" data-confirm-yes="Ya" data-confirm-no="Tidak">Simpan</button>
        </div>
    </section>
@endsection

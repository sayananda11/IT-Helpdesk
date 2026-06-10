@extends('layouts.employee', ['pageTitle' => 'Panduan', 'activeMenu' => 'guide'])

@section('content')
    <section class="employee-guide-page">
        <div class="support-page-header employee-feature-header">
            <div>
                <h2>Panduan</h2>
                <p>Petunjuk penggunaan fitur tiket, chat, dan profil untuk karyawan.</p>
            </div>
        </div>

        <div class="guide-item">
            <div class="guide-row">
                <strong>Cara Membuat Tiket</strong>
                <button type="button" title="Lihat panduan" data-guide-toggle="guide-ticket" aria-expanded="false"><svg class="icon"><use href="#icon-eye"></use></svg></button>
            </div>
            <div class="guide-dropdown" id="guide-ticket" hidden>
                <ol>
                    <li>Buka menu Tiket.</li>
                    <li>Tekan tombol Buat Tiket.</li>
                    <li>Isi laporan, tanggal, dan deskripsi masalah.</li>
                    <li>Setelah data sesuai, tekan Buat Tiket untuk mengirim laporan ke Tim IT.</li>
                </ol>
            </div>
        </div>
        <div class="guide-item">
            <div class="guide-row">
                <strong>Cara Edit Profil</strong>
                <button type="button" title="Lihat panduan" data-guide-toggle="guide-profile" aria-expanded="false"><svg class="icon"><use href="#icon-eye"></use></svg></button>
            </div>
            <div class="guide-dropdown" id="guide-profile" hidden>
                <ol>
                    <li>Buka menu Profil.</li>
                    <li>Periksa data nama, email, dan password.</li>
                    <li>Gunakan ikon edit pada field yang ingin diubah.</li>
                    <li>Tekan Simpan dan konfirmasi perubahan.</li>
                </ol>
            </div>
        </div>
    </section>
@endsection

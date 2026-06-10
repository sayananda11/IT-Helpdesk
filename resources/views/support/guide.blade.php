@extends('layouts.support', ['pageTitle' => 'Panduan', 'activeMenu' => 'guide'])

@section('content')
    <section class="employee-guide-page support-guide-page">
        @php
            $guides = [
            'guide-ticket' => ['Tiket Masuk', ['Buka menu Tiket untuk melihat daftar laporan karyawan.', 'Gunakan Filter, Sortir, atau Cari untuk menemukan tiket tertentu.', 'Klik Detail untuk melihat informasi lengkap, atau Aksi untuk membatalkan, chat, menggunakan sparepart, dan mengirim konfirmasi.', 'Setelah pekerjaan selesai, tekan Konfirmasi agar karyawan dapat menyetujui penyelesaian tiket.']],
            'guide-maintenance' => ['Maintenance Perangkat', ['Buka menu Maintenance Perangkat.', 'Pilih hotel agar daftar perangkat hotel tersebut langsung tampil.', 'Pilih perangkat, periksa detailnya, lalu sesuaikan status, kondisi peripheral, spesifikasi, dan catatan.', 'Gunakan tombol sparepart jika ada komponen yang dipakai, kemudian tekan Simpan.']],
            'guide-report' => ['Report Harian', ['Buka menu Report Harian.', 'Tekan Buat Report untuk mencatat pekerjaan IT harian.', 'Pilih hotel, tanggal, status, kegiatan, dan isi keterangan pekerjaan.', 'Gunakan Unduh Report untuk mengunduh laporan bulanan sesuai hotel, bulan, dan tahun.']],
            'guide-device' => ['Kelola Perangkat', ['Buka menu Kelola Perangkat.', 'Tekan Tambah Perangkat untuk mendaftarkan laptop, komputer, printer, atau perangkat lain.', 'Gunakan ikon lihat untuk detail, ikon edit untuk memperbarui data, dan ikon hapus untuk menghapus setelah konfirmasi.', 'Isi kondisi monitor, keyboard, mouse, dan remarks agar data maintenance lebih siap dipakai.']],
            'guide-sparepart' => ['Kelola Sparepart', ['Buka menu Sparepart, lalu pilih hotel.', 'Gunakan tombol Tambah untuk memasukkan stok sparepart baru.', 'Gunakan Cari untuk memfilter daftar sparepart pada hotel tersebut.', 'Setiap penambahan, edit, penghapusan, dan pemakaian sparepart tercatat pada history perubahan.']],
            'guide-chat' => ['Chat Karyawan', ['Buka menu Chat.', 'Pilih karyawan yang memiliki tiket proses.', 'Pilih tiket yang relevan bila tersedia dari halaman detail atau aksi tiket.', 'Kirim pesan untuk koordinasi pekerjaan selama tiket masih berjalan.']],
            'guide-access-point' => ['Kelola Access Point', ['Buka menu Access Point.', 'Gunakan filter hotel dan cari untuk melihat perangkat jaringan per unit.', 'Tekan Tambah Access Point untuk memasukkan access point baru.', 'Gunakan detail, edit, dan hapus untuk menjaga data MAC address, posisi, status, performa, dan tanggal pembelian tetap akurat.']],
            'guide-profile' => ['Profil', ['Buka menu Profil.', 'Ubah nama, email, area kerja, department, atau password.', 'Kosongkan password jika tidak ingin menggantinya.', 'Tekan Simpan dan konfirmasi perubahan.']],
            ];
        @endphp

        @foreach ($guides as $id => [$title, $steps])
            <div class="guide-item">
                <div class="guide-row">
                    <strong>{{ $title }}</strong>
                    <button type="button" title="Lihat panduan" data-guide-toggle="{{ $id }}" aria-expanded="false"><svg class="icon"><use href="#icon-eye"></use></svg></button>
                </div>
                <div class="guide-dropdown" id="{{ $id }}" hidden>
                    <ol>
                        @foreach ($steps as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ol>
                </div>
            </div>
        @endforeach
    </section>
@endsection

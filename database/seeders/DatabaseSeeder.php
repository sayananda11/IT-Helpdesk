<?php

namespace Database\Seeders;

use App\Models\AccessPoint;
use App\Models\DailyReport;
use App\Models\DeviceInventory;
use App\Models\HelpdeskNotification;
use App\Models\Hotel;
use App\Models\MaintenanceRecord;
use App\Models\ReportActivity;
use App\Models\Sparepart;
use App\Models\SparepartHistory;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TicketProgressNote;
use App\Models\TicketReportCategory;
use App\Models\TicketSparepartUsage;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $password = Hash::make('password123');

        $hotelAddresses = [
            'Hotel 88 Embong Malang' => 'Jl. Embong Malang No. 84, Tegalsari, Surabaya',
            'Hotel 88 Embong Kenongo' => 'Jl. Embong Kenongo No. 11-17, Genteng, Surabaya 60271',
            'Hotel 88 Kedungsari' => 'Jl. Kedungsari No. 78, Tegalsari, Surabaya 60261',
            'Hotel Luminor Jemursari' => 'Jl. Raya Jemursari No. 206-208, Tenggilis Mejoyo, Surabaya 60292',
            'Hotel Luminor Sidoarjo' => 'Jl. Pahlawan, Jetis, Lemahputro, Sidoarjo 61213',
        ];

        collect($hotelAddresses)->each(fn (string $address, string $name) => Hotel::updateOrCreate(
            ['name' => $name],
            ['address' => $address, 'is_active' => true],
        ));

        $hotelId = fn (string $name): int => Hotel::query()
            ->firstOrCreate(['name' => $name], ['address' => $hotelAddresses[$name] ?? null, 'is_active' => true])
            ->id;

        $users = [
            [
                'name' => 'Satria Adhitama',
                'email' => 'manager@waringin.test',
                'role' => 'manager',
                'hotel_unit' => 'Jakarta Area',
                'department' => 'IT Management',
            ],
            [
                'name' => 'Bima Prakoso',
                'email' => 'support@waringin.test',
                'role' => 'support',
                'hotel_unit' => 'Waringin Hospitality',
                'department' => 'IT Support',
            ],
            [
                'name' => 'Maya Larasati',
                'email' => 'support2@waringin.test',
                'role' => 'support',
                'hotel_unit' => 'Waringin Hospitality',
                'department' => 'IT Support',
            ],
            [
                'name' => 'Rina Anggraini',
                'email' => 'karyawan@waringin.test',
                'role' => 'employee',
                'hotel_unit' => 'Hotel 88 Embong Malang',
                'department' => 'Front Office',
            ],
            [
                'name' => 'Dewi Kartika',
                'email' => 'dewi.kartika@waringin.test',
                'role' => 'employee',
                'hotel_unit' => 'Hotel 88 Embong Malang',
                'department' => 'Finance',
            ],
            [
                'name' => 'Agus Santoso',
                'email' => 'agus.santoso@waringin.test',
                'role' => 'employee',
                'hotel_unit' => 'Hotel 88 Embong Kenongo',
                'department' => 'Engineering',
            ],
            [
                'name' => 'Nadia Putri',
                'email' => 'nadia.putri@waringin.test',
                'role' => 'employee',
                'hotel_unit' => 'Hotel 88 Kedungsari',
                'department' => 'Sales',
            ],
            [
                'name' => 'Fajar Ramadhan',
                'email' => 'fajar.ramadhan@waringin.test',
                'role' => 'employee',
                'hotel_unit' => 'Hotel Luminor Jemursari',
                'department' => 'Housekeeping',
            ],
            [
                'name' => 'Sinta Maharani',
                'email' => 'sinta.maharani@waringin.test',
                'role' => 'employee',
                'hotel_unit' => 'Hotel Luminor Sidoarjo',
                'department' => 'Accounting',
            ],
            [
                'name' => 'Rizky Maulana',
                'email' => 'rizky.maulana@waringin.test',
                'role' => 'employee',
                'hotel_unit' => 'Hotel 88 Embong Kenongo',
                'department' => 'Food & Beverage',
            ],
        ];

        foreach ($users as $user) {
            $storedUser = User::withTrashed()->firstOrNew(['email' => $user['email']]);
            $storedUser->forceFill([
                'email' => $user['email'],
                'role' => $user['role'],
                'email_verified_at' => now(),
                'password' => $password,
                'deleted_at' => null,
            ])->save();

            $storedUser->syncRoleProfile($user);
        }

        User::query()
            ->where('role', 'support')
            ->whereNotIn('email', ['support@waringin.test', 'support2@waringin.test'])
            ->get()
            ->each
            ->delete();

        $supportBima = User::where('email', 'support@waringin.test')->firstOrFail();
        $supportMaya = User::where('email', 'support2@waringin.test')->firstOrFail();
        $manager = User::where('email', 'manager@waringin.test')->firstOrFail();
        $employeeByEmail = fn (string $email): User => User::where('email', $email)->firstOrFail();

        foreach ([
            'Cek Wifi Koridor',
            'Cleaning Perangkat',
            'Cek CCTV',
            'Dampingi Teknisi Vendor',
            'Perbaiki Kabel LAN',
            'Instalasi Software',
            'Backup Data Operasional',
            'Maintenance Printer',
            'Update Antivirus',
            'Kegiatan di luar tiket',
        ] as $activity) {
            ReportActivity::updateOrCreate(['name' => $activity], ['name' => $activity]);
        }

        foreach (TicketReportCategory::defaultOptions() as $category) {
            TicketReportCategory::updateOrCreate(
                ['name' => $category['name']],
                ['priority' => $category['priority']],
            );
        }

        $spareparts = [
            ['hotel' => 'Hotel 88 Embong Malang', 'name' => 'Keyboard USB', 'type' => 'Peripheral', 'stock' => 7, 'unit' => 'pcs'],
            ['hotel' => 'Hotel 88 Embong Malang', 'name' => 'Mouse Wireless', 'type' => 'Peripheral', 'stock' => 9, 'unit' => 'pcs'],
            ['hotel' => 'Hotel 88 Embong Malang', 'name' => 'Toner HP 85A', 'type' => 'Printer', 'stock' => 4, 'unit' => 'box'],
            ['hotel' => 'Hotel 88 Embong Kenongo', 'name' => 'Kabel LAN 5m', 'type' => 'Network', 'stock' => 14, 'unit' => 'pcs'],
            ['hotel' => 'Hotel 88 Embong Kenongo', 'name' => 'RJ45 Connector', 'type' => 'Network', 'stock' => 80, 'unit' => 'pcs'],
            ['hotel' => 'Hotel 88 Kedungsari', 'name' => 'Adaptor 12V', 'type' => 'Power', 'stock' => 6, 'unit' => 'pcs'],
            ['hotel' => 'Hotel Luminor Jemursari', 'name' => 'SSD 256GB', 'type' => 'Storage', 'stock' => 3, 'unit' => 'pcs'],
            ['hotel' => 'Hotel Luminor Jemursari', 'name' => 'RAM DDR4 8GB', 'type' => 'Memory', 'stock' => 5, 'unit' => 'pcs'],
            ['hotel' => 'Hotel Luminor Sidoarjo', 'name' => 'Toner Canon 337', 'type' => 'Printer', 'stock' => 5, 'unit' => 'box'],
            ['hotel' => 'Hotel Luminor Sidoarjo', 'name' => 'UPS Battery 12V', 'type' => 'Power', 'stock' => 4, 'unit' => 'pcs'],
        ];

        foreach ($spareparts as $sparepartData) {
            $sparepart = Sparepart::updateOrCreate(
                ['hotel_id' => $hotelId($sparepartData['hotel']), 'name' => $sparepartData['name']],
                $sparepartData + ['deleted_at' => null],
            );

            SparepartHistory::updateOrCreate(
                ['sparepart_id' => $sparepart->id, 'activity' => 'Stok Awal Dummy'],
                [
                    'user_id' => $supportBima->id,
                    'hotel' => $sparepart->hotel,
                    'sparepart_name' => $sparepart->name,
                    'before' => '-',
                    'after' => "{$sparepart->type}, {$sparepart->stock} {$sparepart->unit}",
                ],
            );
        }

        $devices = [
            ['hotel' => 'Hotel 88 Embong Malang', 'department' => 'Front Office', 'staff' => 'Rina Anggraini', 'type' => 'Komputer', 'device_type' => 'PC FO-01', 'model' => 'Dell OptiPlex 3080', 'status' => 'Aktif', 'monitor' => 'Dell 22 inch', 'keyboard' => 'Logitech K120', 'mouse' => 'Logitech M90', 'printer' => 'Epson LX-310', 'ups' => 'APC 650VA', 'spec' => 'Windows 11 Pro, Intel i5, RAM 8GB, SSD 256GB', 'remarks' => 'Digunakan untuk check-in dan VHP.'],
            ['hotel' => 'Hotel 88 Embong Malang', 'department' => 'Finance', 'staff' => 'Dewi Kartika', 'type' => 'Laptop', 'device_type' => 'Laptop FIN-01', 'model' => 'Lenovo ThinkPad E14', 'status' => 'Aktif', 'monitor' => 'LG 24 inch', 'keyboard' => 'Internal', 'mouse' => 'Logitech M170', 'printer' => 'HP LaserJet P1102', 'ups' => 'ICA 600VA', 'spec' => 'Windows 11 Pro, Intel i5, RAM 16GB, SSD 512GB', 'remarks' => 'Normal.'],
            ['hotel' => 'Hotel 88 Embong Kenongo', 'department' => 'Engineering', 'staff' => 'Agus Santoso', 'type' => 'Komputer', 'device_type' => 'PC ENG-01', 'model' => 'HP ProDesk 400', 'status' => 'Aktif', 'monitor' => 'AOC 20 inch', 'keyboard' => 'Logitech K120', 'mouse' => 'Logitech M90', 'printer' => '-', 'ups' => 'APC 650VA', 'spec' => 'Windows 10 Pro, Intel i3, RAM 8GB, SSD 240GB', 'remarks' => 'Perlu cleaning rutin karena area workshop.'],
            ['hotel' => 'Hotel 88 Embong Kenongo', 'department' => 'Food & Beverage', 'staff' => 'Rizky Maulana', 'type' => 'Printer', 'device_type' => 'Printer POS', 'model' => 'Epson TM-U220', 'status' => 'Aktif', 'monitor' => '-', 'keyboard' => '-', 'mouse' => '-', 'printer' => 'Epson TM-U220', 'ups' => 'ICA 600VA', 'spec' => 'Printer kasir restoran', 'remarks' => 'Ribbon tersedia.'],
            ['hotel' => 'Hotel 88 Kedungsari', 'department' => 'Sales', 'staff' => 'Nadia Putri', 'type' => 'Laptop', 'device_type' => 'Laptop SLS-01', 'model' => 'Asus ExpertBook', 'status' => 'Aktif', 'monitor' => '-', 'keyboard' => 'Internal', 'mouse' => 'Logitech M170', 'printer' => '-', 'ups' => '-', 'spec' => 'Windows 11 Home, Intel i5, RAM 8GB, SSD 512GB', 'remarks' => 'Dipakai mobile untuk sales call.'],
            ['hotel' => 'Hotel Luminor Jemursari', 'department' => 'Housekeeping', 'staff' => 'Fajar Ramadhan', 'type' => 'Tablet', 'device_type' => 'Tablet HK-01', 'model' => 'Samsung Galaxy Tab A8', 'status' => 'Aktif', 'monitor' => '-', 'keyboard' => '-', 'mouse' => '-', 'printer' => '-', 'ups' => '-', 'spec' => 'Android 13, Wi-Fi only', 'remarks' => 'Untuk input lost and found.'],
            ['hotel' => 'Hotel Luminor Jemursari', 'department' => 'Front Office', 'staff' => 'Front Office Backup', 'type' => 'Komputer', 'device_type' => 'PC FO-Backup', 'model' => 'Dell OptiPlex 3060', 'status' => 'Tidak Aktif', 'monitor' => 'Samsung 19 inch', 'keyboard' => 'Logitech K120', 'mouse' => 'Logitech M90', 'printer' => '-', 'ups' => 'APC 650VA', 'spec' => 'Windows 10 Pro, Intel i3, RAM 4GB, HDD 500GB', 'remarks' => 'Menunggu upgrade SSD.'],
            ['hotel' => 'Hotel Luminor Sidoarjo', 'department' => 'Accounting', 'staff' => 'Sinta Maharani', 'type' => 'Komputer', 'device_type' => 'PC ACC-01', 'model' => 'Lenovo V50t', 'status' => 'Aktif', 'monitor' => 'Lenovo 22 inch', 'keyboard' => 'Lenovo USB', 'mouse' => 'Lenovo USB', 'printer' => 'Canon MF3010', 'ups' => 'ICA 1200VA', 'spec' => 'Windows 11 Pro, Intel i5, RAM 8GB, SSD 256GB', 'remarks' => 'Normal.'],
            ['hotel' => 'Hotel Luminor Sidoarjo', 'department' => 'Front Office', 'staff' => 'FO Sidoarjo Backup', 'type' => 'Printer', 'device_type' => 'Printer FO', 'model' => 'Epson LQ-310', 'status' => 'Aktif', 'monitor' => '-', 'keyboard' => '-', 'mouse' => '-', 'printer' => 'Epson LQ-310', 'ups' => 'APC 650VA', 'spec' => 'Printer dot matrix untuk invoice', 'remarks' => 'Perlu cek head printer bulanan.'],
        ];

        foreach ($devices as $device) {
            DeviceInventory::updateOrCreate(
                [
                    'hotel_id' => $hotelId($device['hotel']),
                    'department' => $device['department'],
                    'staff' => $device['staff'],
                    'device_type' => $device['device_type'],
                ],
                $device + ['deleted_at' => null],
            );
        }

        Ticket::withTrashed()
            ->where('ticket_code', 'like', 'HD-2026-%')
            ->get()
            ->each
            ->delete();

        $tickets = [
            ['ticket_code' => 'T1', 'email' => 'karyawan@waringin.test', 'support' => $supportBima, 'report' => 'PC Front Office lambat', 'department' => 'Front Office', 'hotel' => 'Hotel 88 Embong Malang', 'description' => 'PC check-in sering freeze saat membuka aplikasi operasional.', 'is_pinned' => false, 'reported_at' => now()->subDays(12)->setTime(8, 20), 'resolved_at' => now()->subDays(12)->setTime(10, 5), 'confirmed_at' => now()->subDays(12)->setTime(10, 25), 'action_note' => 'Temporary files dibersihkan dan startup aplikasi dirapikan.'],
            ['ticket_code' => 'T2', 'email' => 'dewi.kartika@waringin.test', 'support' => $supportMaya, 'report' => 'Printer Finance tidak mencetak', 'department' => 'Finance', 'hotel' => 'Hotel 88 Embong Malang', 'description' => 'Printer invoice finance muncul paper jam walau kertas sudah diganti.', 'is_pinned' => true, 'reported_at' => now()->subDays(11)->setTime(9, 15), 'resolved_at' => now()->subDays(11)->setTime(11, 0), 'confirmed_at' => now()->subDays(11)->setTime(11, 20), 'action_note' => 'Roller dibersihkan dan toner dicek. Hasil print test sudah normal.'],
            ['ticket_code' => 'T3', 'email' => 'agus.santoso@waringin.test', 'support' => $supportBima, 'report' => 'Kabel LAN putus di ruang engineering', 'department' => 'Engineering', 'hotel' => 'Hotel 88 Embong Kenongo', 'description' => 'Koneksi PC engineering putus nyambung sejak pagi.', 'is_pinned' => false, 'reported_at' => now()->subDays(10)->setTime(13, 10), 'resolved_at' => now()->subDays(10)->setTime(14, 35), 'confirmed_at' => now()->subDays(10)->setTime(15, 0), 'action_note' => 'Kabel patch diganti dan port switch diuji ulang.'],
            ['ticket_code' => 'T4', 'email' => 'nadia.putri@waringin.test', 'support' => $supportMaya, 'report' => 'Wi-Fi meeting room tidak stabil', 'department' => 'Sales', 'hotel' => 'Hotel 88 Kedungsari', 'description' => 'Koneksi Wi-Fi meeting room sering drop saat presentasi tamu.', 'is_pinned' => true, 'reported_at' => now()->subDays(8)->setTime(15, 25), 'resolved_at' => now()->subDays(8)->setTime(16, 40), 'confirmed_at' => now()->subDays(8)->setTime(17, 0), 'action_note' => 'Channel AP disesuaikan dan koneksi meeting room stabil.'],
            ['ticket_code' => 'T5', 'email' => 'fajar.ramadhan@waringin.test', 'support' => $supportBima, 'report' => 'Tablet housekeeping tidak sinkron', 'department' => 'Housekeeping', 'hotel' => 'Hotel Luminor Jemursari', 'description' => 'Status kamar di tablet housekeeping terlambat sinkron.', 'is_pinned' => false, 'reported_at' => now()->subDays(7)->setTime(10, 45), 'resolved_at' => now()->subDays(7)->setTime(12, 10), 'confirmed_at' => now()->subDays(7)->setTime(12, 25), 'action_note' => 'Cache aplikasi dibersihkan dan akun disinkronkan ulang.'],
            ['ticket_code' => 'T6', 'email' => 'sinta.maharani@waringin.test', 'support' => $supportMaya, 'report' => 'Aplikasi accounting tidak bisa login', 'department' => 'Accounting', 'hotel' => 'Hotel Luminor Sidoarjo', 'description' => 'Akun accounting terkunci setelah beberapa kali gagal login.', 'is_pinned' => false, 'reported_at' => now()->subDays(6)->setTime(8, 40), 'resolved_at' => now()->subDays(6)->setTime(9, 15), 'confirmed_at' => now()->subDays(6)->setTime(9, 30), 'action_note' => 'Reset session dan edukasi password policy.'],
            ['ticket_code' => 'T7', 'email' => 'rizky.maulana@waringin.test', 'support' => $supportBima, 'report' => 'Printer kitchen lambat', 'department' => 'Food & Beverage', 'hotel' => 'Hotel 88 Embong Kenongo', 'description' => 'Order restoran terlambat keluar dari printer kitchen.', 'is_pinned' => false, 'reported_at' => now()->subDays(5)->setTime(18, 20), 'resolved_at' => now()->subDays(5)->setTime(18, 55), 'confirmed_at' => now()->subDays(5)->setTime(19, 10), 'action_note' => 'Printer POS direstart, spooler dibersihkan, dan order test berhasil.'],
            ['ticket_code' => 'T8', 'email' => 'karyawan@waringin.test', 'support' => $supportMaya, 'report' => 'Mouse FO rusak', 'department' => 'Front Office', 'hotel' => 'Hotel 88 Embong Malang', 'description' => 'Klik kiri mouse front office sering double click.', 'is_pinned' => false, 'reported_at' => now()->subDays(4)->setTime(7, 55), 'resolved_at' => now()->subDays(4)->setTime(8, 30), 'confirmed_at' => now()->subDays(4)->setTime(8, 45), 'action_note' => 'Mouse diganti menggunakan stok IT.'],
            ['ticket_code' => 'T9', 'email' => 'dewi.kartika@waringin.test', 'support' => $supportBima, 'report' => 'Permintaan instalasi PDF tools', 'department' => 'Finance', 'hotel' => 'Hotel 88 Embong Malang', 'description' => 'Finance membutuhkan aplikasi PDF untuk merge invoice bulanan.', 'is_pinned' => false, 'reported_at' => now()->subDays(3)->setTime(16, 5), 'resolved_at' => now()->subDays(3)->setTime(16, 45), 'confirmed_at' => now()->subDays(3)->setTime(17, 0), 'action_note' => 'PDF tools legal/freeware dipasang dan shortcut dibuat.'],
            ['ticket_code' => 'T10', 'email' => 'agus.santoso@waringin.test', 'support' => $supportMaya, 'report' => 'CCTV loading lambat', 'department' => 'Engineering', 'hotel' => 'Hotel 88 Embong Kenongo', 'description' => 'Playback CCTV area parkir butuh waktu lama saat dibuka.', 'is_pinned' => false, 'reported_at' => now()->subDays(2)->setTime(11, 45), 'resolved_at' => now()->subDays(2)->setTime(13, 10), 'confirmed_at' => now()->subDays(2)->setTime(13, 25), 'action_note' => 'Storage NVR dibersihkan dan koneksi switch diuji.'],
            ['ticket_code' => 'T11', 'email' => 'fajar.ramadhan@waringin.test', 'support' => $supportBima, 'report' => 'PC backup FO tidak menyala', 'department' => 'Front Office', 'hotel' => 'Hotel Luminor Jemursari', 'description' => 'PC backup front office tidak menyala setelah listrik padam.', 'is_pinned' => false, 'reported_at' => now()->subDay()->setTime(9, 30), 'resolved_at' => now()->subDay()->setTime(10, 45), 'confirmed_at' => now()->subDay()->setTime(11, 0), 'action_note' => 'Kabel power dan UPS dicek, PC backup kembali menyala.'],
            ['ticket_code' => 'T12', 'email' => 'sinta.maharani@waringin.test', 'support' => $supportMaya, 'report' => 'UPS accounting bunyi terus', 'department' => 'Accounting', 'hotel' => 'Hotel Luminor Sidoarjo', 'description' => 'UPS accounting berbunyi setiap 5 menit walau listrik normal.', 'is_pinned' => false, 'reported_at' => now()->setTime(10, 5), 'resolved_at' => now()->setTime(11, 20), 'confirmed_at' => now()->setTime(11, 40), 'action_note' => 'Baterai UPS diganti dan charging diuji.'],
        ];

        foreach ($tickets as $ticketData) {
            $reporter = $employeeByEmail($ticketData['email']);
            $support = $ticketData['support'];

            $ticket = Ticket::updateOrCreate(
                ['ticket_code' => $ticketData['ticket_code']],
                [
                    'user_id' => $reporter->id,
                    'assigned_to' => $support->id,
                    'report' => $ticketData['report'],
                    'department' => $ticketData['department'],
                    'hotel' => $ticketData['hotel'],
                    'description' => $ticketData['description'],
                    'action_note' => $ticketData['action_note'],
                    'status' => 'selesai',
                    'is_pinned' => $ticketData['is_pinned'],
                    'reported_at' => $ticketData['reported_at'],
                    'processed_at' => $ticketData['reported_at']->copy()->addMinutes(15),
                    'resolved_at' => $ticketData['resolved_at'],
                    'confirmed_at' => $ticketData['confirmed_at'],
                    'deleted_at' => null,
                ],
            );

            $progressAt = $ticketData['reported_at']->copy()->addMinutes(30);
            $progressNote = TicketProgressNote::updateOrCreate(
                ['ticket_id' => $ticket->id, 'user_id' => $support->id, 'note' => 'Pengecekan awal dilakukan. '.$ticketData['action_note']],
                [],
            );
            $progressNote->forceFill(['created_at' => $progressAt, 'updated_at' => $progressAt])->saveQuietly();

            HelpdeskNotification::updateOrCreate(
                ['user_id' => $reporter->id, 'ticket_id' => $ticket->id, 'type' => 'seed-'.$ticket->ticket_code],
                [
                    'title' => 'Update tiket '.$ticket->ticket_code,
                    'body' => "Tiket #{$ticket->ticket_code} berstatus {$ticket->statusLabel()}.",
                    'read_at' => now()->subHours(4),
                ],
            );
        }

        Ticket::withTrashed()
            ->where('status', 'dikembalikan')
            ->update([
                'status' => 'selesai',
                'resolved_at' => now(),
                'confirmed_at' => now(),
            ]);

        $chatLines = [
            'T1' => [
                ['from' => 'karyawan@waringin.test', 'to' => 'support@waringin.test', 'message' => 'Pagi, PC FO freeze saat buka aplikasi operasional.', 'minutes' => 5],
                ['from' => 'support@waringin.test', 'to' => 'karyawan@waringin.test', 'message' => 'Saya remote dulu, mohon aplikasi jangan ditutup.', 'minutes' => 15],
                ['from' => 'support@waringin.test', 'to' => 'karyawan@waringin.test', 'message' => 'Sudah dibersihkan dan restart. Silakan dicoba.', 'minutes' => 100],
                ['from' => 'karyawan@waringin.test', 'to' => 'support@waringin.test', 'message' => 'Sudah normal, terima kasih.', 'minutes' => 120],
            ],
            'T2' => [
                ['from' => 'dewi.kartika@waringin.test', 'to' => 'support2@waringin.test', 'message' => 'Printer finance paper jam terus.', 'minutes' => 8],
                ['from' => 'support2@waringin.test', 'to' => 'dewi.kartika@waringin.test', 'message' => 'Saya cek roller dan jalur kertasnya.', 'minutes' => 25],
                ['from' => 'support2@waringin.test', 'to' => 'dewi.kartika@waringin.test', 'message' => 'Sudah saya bersihkan, mohon konfirmasi hasil print test.', 'minutes' => 110],
            ],
            'T4' => [
                ['from' => 'nadia.putri@waringin.test', 'to' => 'support2@waringin.test', 'message' => 'Wi-Fi meeting room drop saat presentasi.', 'minutes' => 10],
                ['from' => 'support2@waringin.test', 'to' => 'nadia.putri@waringin.test', 'message' => 'Saya pindahkan channel AP dan monitor sampai event selesai.', 'minutes' => 45],
                ['from' => 'manager@waringin.test', 'to' => 'support2@waringin.test', 'message' => 'Prioritaskan karena ada event sore ini.', 'minutes' => 55],
            ],
            'T8' => [
                ['from' => 'karyawan@waringin.test', 'to' => 'support2@waringin.test', 'message' => 'Mouse FO klik kiri sering double click.', 'minutes' => 3],
                ['from' => 'support2@waringin.test', 'to' => 'karyawan@waringin.test', 'message' => 'Saya ganti dengan mouse stok baru ya.', 'minutes' => 20],
                ['from' => 'karyawan@waringin.test', 'to' => 'support2@waringin.test', 'message' => 'Sudah enak dipakai.', 'minutes' => 50],
            ],
            'T10' => [
                ['from' => 'agus.santoso@waringin.test', 'to' => 'support2@waringin.test', 'message' => 'Playback CCTV parkir lambat sekali.', 'minutes' => 5],
                ['from' => 'support2@waringin.test', 'to' => 'agus.santoso@waringin.test', 'message' => 'Saya cek NVR dan storage dulu.', 'minutes' => 35],
            ],
            'T12' => [
                ['from' => 'sinta.maharani@waringin.test', 'to' => 'support2@waringin.test', 'message' => 'UPS accounting bunyi padahal listrik normal.', 'minutes' => 7],
                ['from' => 'support2@waringin.test', 'to' => 'sinta.maharani@waringin.test', 'message' => 'Baterai sudah lemah, saya ganti dari stok.', 'minutes' => 45],
                ['from' => 'support2@waringin.test', 'to' => 'sinta.maharani@waringin.test', 'message' => 'Sudah diganti. Mohon konfirmasi setelah dipakai siang ini.', 'minutes' => 80],
            ],
        ];

        foreach ($chatLines as $ticketCode => $messages) {
            $ticket = Ticket::where('ticket_code', $ticketCode)->firstOrFail();

            foreach ($messages as $message) {
                $sender = User::where('email', $message['from'])->firstOrFail();
                $receiver = User::where('email', $message['to'])->firstOrFail();
                $chat = TicketMessage::updateOrCreate(
                    ['ticket_id' => $ticket->id, 'sender_id' => $sender->id, 'message' => $message['message']],
                    ['receiver_id' => $receiver->id],
                );

                $createdAt = $ticket->reported_at?->copy()->addMinutes($message['minutes']) ?? now();
                $chat->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
            }
        }

        $reports = [
            ['user' => $supportBima, 'work_date' => now()->subDays(12)->toDateString(), 'recorded_at' => now()->subDays(12)->setTime(16, 30), 'activity' => 'Cleaning Perangkat', 'hotel' => 'Hotel 88 Embong Malang', 'department' => 'Front Office', 'status' => 'Selesai', 'description' => 'Membersihkan cache dan startup PC Front Office setelah tiket T1.'],
            ['user' => $supportMaya, 'work_date' => now()->subDays(11)->toDateString(), 'recorded_at' => now()->subDays(11)->setTime(17, 0), 'activity' => 'Maintenance Printer', 'hotel' => 'Hotel 88 Embong Malang', 'department' => 'Finance', 'status' => 'Proses', 'description' => 'Cek paper path printer finance dan menunggu konfirmasi hasil cetak.'],
            ['user' => $supportBima, 'work_date' => now()->subDays(10)->toDateString(), 'recorded_at' => now()->subDays(10)->setTime(15, 30), 'activity' => 'Perbaiki Kabel LAN', 'hotel' => 'Hotel 88 Embong Kenongo', 'department' => 'Engineering', 'status' => 'Selesai', 'description' => 'Mengganti kabel patch dan tes koneksi PC engineering.'],
            ['user' => $supportMaya, 'work_date' => now()->subDays(8)->toDateString(), 'recorded_at' => now()->subDays(8)->setTime(18, 15), 'activity' => 'Cek Wifi Koridor', 'hotel' => 'Hotel 88 Kedungsari', 'department' => 'Sales', 'status' => 'Proses', 'description' => 'Monitoring channel access point meeting room.'],
            ['user' => $supportBima, 'work_date' => now()->subDays(7)->toDateString(), 'recorded_at' => now()->subDays(7)->setTime(15, 45), 'activity' => 'Instalasi Software', 'hotel' => 'Hotel Luminor Jemursari', 'department' => 'Housekeeping', 'status' => 'Selesai', 'description' => 'Sinkronisasi aplikasi housekeeping pada tablet HK-01.'],
            ['user' => $supportMaya, 'work_date' => now()->subDays(6)->toDateString(), 'recorded_at' => now()->subDays(6)->setTime(16, 0), 'activity' => 'Kegiatan di luar tiket', 'hotel' => 'Hotel Luminor Sidoarjo', 'department' => 'Accounting', 'status' => 'Selesai', 'description' => 'Reset akses aplikasi accounting dan pengecekan akun user.'],
            ['user' => $supportBima, 'work_date' => now()->subDays(4)->toDateString(), 'recorded_at' => now()->subDays(4)->setTime(16, 10), 'activity' => 'Cleaning Perangkat', 'hotel' => 'Hotel 88 Embong Malang', 'department' => 'Front Office', 'status' => 'Selesai', 'description' => 'Mengganti mouse Front Office dan mencatat penggunaan sparepart.'],
            ['user' => $supportMaya, 'work_date' => now()->subDays(2)->toDateString(), 'recorded_at' => now()->subDays(2)->setTime(17, 20), 'activity' => 'Cek CCTV', 'hotel' => 'Hotel 88 Embong Kenongo', 'department' => 'Engineering', 'status' => 'Proses', 'description' => 'Pengecekan NVR, storage, dan switch CCTV area parkir.'],
            ['user' => $supportMaya, 'work_date' => now()->toDateString(), 'recorded_at' => now()->setTime(13, 15), 'activity' => 'Maintenance Printer', 'hotel' => 'Hotel Luminor Sidoarjo', 'department' => 'Accounting', 'status' => 'Selesai', 'description' => 'Penggantian baterai UPS accounting dan test charging.'],
        ];

        foreach ($reports as $report) {
            DailyReport::updateOrCreate(
                ['work_date' => $report['work_date'], 'activity' => $report['activity'], 'hotel_id' => $hotelId($report['hotel'])],
                [
                    'user_id' => $report['user']->id,
                    'recorded_at' => $report['recorded_at'],
                    'hotel' => $report['hotel'],
                    'department' => $report['department'],
                    'status' => $report['status'],
                    'description' => $report['description'],
                    'deleted_at' => null,
                ],
            );
        }

        $maintenanceRecords = [
            ['device' => ['Hotel 88 Embong Malang', 'Front Office', 'Rina Anggraini', 'PC FO-01'], 'user' => $supportBima, 'maintenance_date' => now()->subDays(12)->toDateString(), 'status' => 'Aktif', 'notes' => 'Cleaning cache, cek health SSD, update browser, dan test aplikasi operasional.', 'spareparts' => []],
            ['device' => ['Hotel 88 Embong Malang', 'Finance', 'Dewi Kartika', 'Laptop FIN-01'], 'user' => $supportMaya, 'maintenance_date' => now()->subDays(11)->toDateString(), 'status' => 'Aktif', 'notes' => 'Cek printer finance, cleaning roller, dan test print invoice.', 'spareparts' => [['Toner HP 85A', 1]]],
            ['device' => ['Hotel 88 Embong Kenongo', 'Engineering', 'Agus Santoso', 'PC ENG-01'], 'user' => $supportBima, 'maintenance_date' => now()->subDays(10)->toDateString(), 'status' => 'Aktif', 'notes' => 'Ganti kabel patch, rapikan jalur LAN, dan test ping gateway.', 'spareparts' => [['Kabel LAN 5m', 1], ['RJ45 Connector', 2]]],
            ['device' => ['Hotel Luminor Jemursari', 'Front Office', 'Front Office Backup', 'PC FO-Backup'], 'user' => $supportBima, 'maintenance_date' => now()->subDay()->toDateString(), 'status' => 'Tidak Aktif', 'notes' => 'PC tidak menyala stabil, indikasi PSU lemah. Menunggu approval pengadaan.', 'spareparts' => []],
            ['device' => ['Hotel Luminor Sidoarjo', 'Accounting', 'Sinta Maharani', 'PC ACC-01'], 'user' => $supportMaya, 'maintenance_date' => now()->toDateString(), 'status' => 'Aktif', 'notes' => 'Ganti baterai UPS dan lakukan charging test selama 30 menit.', 'spareparts' => [['UPS Battery 12V', 1]]],
        ];

        foreach ($maintenanceRecords as $recordData) {
            [$hotel, $department, $staff, $deviceType] = $recordData['device'];
            $device = DeviceInventory::query()
                ->where('hotel_id', $hotelId($hotel))
                ->where('department', $department)
                ->where('staff', $staff)
                ->where('device_type', $deviceType)
                ->firstOrFail();

            $record = MaintenanceRecord::updateOrCreate(
                ['device_inventory_id' => $device->id, 'maintenance_date' => $recordData['maintenance_date']],
                [
                    'user_id' => $recordData['user']->id,
                    'hotel' => $hotel,
                    'department' => $device->department,
                    'staff' => $device->staff,
                    'device_type' => $device->device_type,
                    'model' => $device->model,
                    'status' => $recordData['status'],
                    'monitor' => $device->monitor,
                    'keyboard' => $device->keyboard,
                    'mouse' => $device->mouse,
                    'printer' => $device->printer,
                    'ups' => $device->ups,
                    'spec' => $device->spec,
                    'remarks' => $device->remarks,
                    'notes' => $recordData['notes'],
                    'deleted_at' => null,
                ],
            );

            foreach ($recordData['spareparts'] as [$name, $quantity]) {
                $sparepart = Sparepart::query()
                    ->where('hotel_id', $hotelId($hotel))
                    ->where('name', $name)
                    ->firstOrFail();

                $record->spareparts()->syncWithoutDetaching([
                    $sparepart->id => ['quantity' => $quantity],
                ]);

                SparepartHistory::updateOrCreate(
                    ['sparepart_id' => $sparepart->id, 'activity' => 'Dipakai Maintenance '.$recordData['maintenance_date']],
                    [
                        'user_id' => $recordData['user']->id,
                        'hotel' => $sparepart->hotel,
                        'sparepart_name' => $sparepart->name,
                        'before' => ($sparepart->stock + $quantity).' '.$sparepart->unit,
                        'after' => $sparepart->stock.' '.$sparepart->unit,
                    ],
                );
            }
        }

        $ticketSpareparts = [
            ['ticket' => 'T3', 'hotel' => 'Hotel 88 Embong Kenongo', 'name' => 'Kabel LAN 5m', 'quantity' => 1, 'user' => $supportBima],
            ['ticket' => 'T8', 'hotel' => 'Hotel 88 Embong Malang', 'name' => 'Mouse Wireless', 'quantity' => 1, 'user' => $supportMaya],
            ['ticket' => 'T12', 'hotel' => 'Hotel Luminor Sidoarjo', 'name' => 'UPS Battery 12V', 'quantity' => 1, 'user' => $supportMaya],
        ];

        foreach ($ticketSpareparts as $usage) {
            $ticket = Ticket::where('ticket_code', $usage['ticket'])->firstOrFail();
            $sparepart = Sparepart::query()
                ->where('hotel_id', $hotelId($usage['hotel']))
                ->where('name', $usage['name'])
                ->firstOrFail();

            TicketSparepartUsage::updateOrCreate(
                ['ticket_id' => $ticket->id, 'sparepart_id' => $sparepart->id],
                [
                    'user_id' => $usage['user']->id,
                    'sparepart_name' => $sparepart->name,
                    'unit' => $sparepart->unit,
                    'quantity' => $usage['quantity'],
                    'stock_before' => $sparepart->stock + $usage['quantity'],
                    'stock_after' => $sparepart->stock,
                ],
            );

            SparepartHistory::updateOrCreate(
                ['sparepart_id' => $sparepart->id, 'activity' => 'Dipakai Tiket '.$ticket->ticket_code],
                [
                    'user_id' => $usage['user']->id,
                    'hotel' => $sparepart->hotel,
                    'sparepart_name' => $sparepart->name,
                    'before' => ($sparepart->stock + $usage['quantity']).' '.$sparepart->unit,
                    'after' => $sparepart->stock.' '.$sparepart->unit,
                ],
            );
        }

        $accessPoints = require database_path('seeders/data/access_points.php');
        $accessPoints = collect($accessPoints)
            ->merge([
                ['hotel' => 'Hotel 88 Embong Malang', 'name' => 'Lobby - 1', 'brand' => 'Ruijie', 'type' => 'RG-RAP2260', 'mac_address' => '70:85:C4:EA:01:01', 'position' => 'Area lobby utama', 'performance' => '95%', 'status' => 'Online', 'purchase_date' => '12 - 01 - 2025', 'notes' => 'Dummy: cover lobby dan front desk.'],
                ['hotel' => 'Hotel 88 Embong Malang', 'name' => 'FO Back Office', 'brand' => 'TP-Link', 'type' => 'EAP225', 'mac_address' => '70:85:C4:EA:01:02', 'position' => 'Back office FO', 'performance' => '88%', 'status' => 'Online', 'purchase_date' => '20 - 02 - 2025', 'notes' => 'Dummy: perlu monitoring saat okupansi tinggi.'],
                ['hotel' => 'Hotel 88 Embong Kenongo', 'name' => 'Engineering - 1', 'brand' => 'Ruijie', 'type' => 'RG-RAP2200', 'mac_address' => '70:85:C4:EA:02:01', 'position' => 'Ruang engineering', 'performance' => '76%', 'status' => 'Online', 'purchase_date' => '18 - 11 - 2022', 'notes' => 'Dummy: sinyal menurun karena area tertutup.'],
                ['hotel' => 'Hotel 88 Kedungsari', 'name' => 'Meeting Room - 1', 'brand' => 'Ubiquiti', 'type' => 'U6+', 'mac_address' => '70:85:C4:EA:03:01', 'position' => 'Meeting room', 'performance' => '62%', 'status' => 'Online', 'purchase_date' => '15 - 03 - 2025', 'notes' => 'Dummy: sedang dipantau karena tiket Wi-Fi.'],
                ['hotel' => 'Hotel Luminor Jemursari', 'name' => 'Housekeeping Office', 'brand' => 'TP-Link', 'type' => 'EAP245', 'mac_address' => '70:85:C4:EA:04:01', 'position' => 'Office housekeeping', 'performance' => '91%', 'status' => 'Online', 'purchase_date' => '10 - 04 - 2025', 'notes' => 'Dummy: digunakan tablet housekeeping.'],
                ['hotel' => 'Hotel Luminor Sidoarjo', 'name' => 'Accounting Office', 'brand' => 'Ruijie', 'type' => 'RG-RAP2260', 'mac_address' => '70:85:C4:EA:05:01', 'position' => 'Office accounting', 'performance' => '84%', 'status' => 'Online', 'purchase_date' => '08 - 05 - 2025', 'notes' => 'Dummy: koneksi stabil.'],
            ])
            ->all();

        collect($accessPoints)
            ->pluck('hotel')
            ->filter()
            ->unique()
            ->each(fn (string $name) => Hotel::updateOrCreate(
                ['name' => $name],
                ['address' => $hotelAddresses[$name] ?? null, 'is_active' => true],
            ));

        foreach ($accessPoints as $accessPoint) {
            AccessPoint::updateOrCreate(
                [
                    'hotel_id' => $hotelId($accessPoint['hotel']),
                    'mac_address' => $accessPoint['mac_address'],
                    'name' => $accessPoint['name'],
                ],
                $accessPoint + ['deleted_at' => null],
            );
        }
    }
}

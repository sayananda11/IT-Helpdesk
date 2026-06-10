# Panduan Belajar Kode Web Helpdesk

Panduan ini dibuat untuk membantu memahami seluruh alur kode aplikasi web helpdesk secara bertahap. Bacalah sambil membuka proyek di VSCode. Urutannya dibuat dari gambaran besar menuju detail method, supaya alurnya tidak terasa loncat-loncat.

## 1. Cara Membuka dan Menelusuri Kode di VSCode

### 1.1. Buka folder proyek

1. Buka VSCode.
2. Pilih menu `File > Open Folder`.
3. Pilih folder:

```text
C:\Users\lenov\Documents\SKRIPSI\web-helpdesk
```

4. Setelah terbuka, pastikan panel kiri `Explorer` menampilkan folder seperti `app`, `routes`, `resources`, `database`, dan `docs`.

### 1.2. Shortcut VSCode yang paling berguna

| Kebutuhan | Shortcut |
| --- | --- |
| Membuka file cepat | `Ctrl + P` |
| Mencari teks di seluruh proyek | `Ctrl + Shift + F` |
| Lompat ke nomor baris | `Ctrl + G` |
| Melihat daftar function dalam file | `Ctrl + Shift + O` |
| Go to Definition | `F12` |
| Peek Definition tanpa pindah tab | `Alt + F12` |
| Membuka terminal VSCode | `` Ctrl + ` `` |
| Split editor kanan-kiri | `Ctrl + \` |

Contoh penggunaan:

```text
Ctrl + P -> ketik routes/web.php -> Enter
Ctrl + G -> ketik 181 -> Enter
```

Artinya kamu membuka file `routes/web.php` lalu langsung lompat ke baris route karyawan.

### 1.3. Cara membaca kode Laravel

Laravel biasanya mengalir seperti ini:

```text
URL di browser
-> routes/web.php
-> Controller method
-> Model / Database
-> Blade View
-> JavaScript jika ada interaksi halaman
```

Jadi setiap kali belajar satu fitur, urutannya:

1. Buka route-nya.
2. Lihat controller method yang dipanggil.
3. Lihat model yang dipakai.
4. Lihat view Blade yang ditampilkan.
5. Lihat JavaScript bila fitur tersebut realtime, modal, filter, atau popover.

## 2. Peta Folder Penting

| Folder / file | Fungsi |
| --- | --- |
| `routes/web.php` | Daftar URL aplikasi dan method controller yang dipanggil |
| `routes/channels.php` | Izin channel realtime untuk chat dan notifikasi |
| `app/Http/Controllers/AuthController.php` | Login dan logout |
| `app/Http/Controllers/EmployeeController.php` | Seluruh alur karyawan |
| `app/Http/Controllers/SupportController.php` | Seluruh alur IT Support dan IT Manager |
| `app/Models` | Representasi tabel database dan relasi antar data |
| `app/Events` | Event realtime untuk chat dan notifikasi |
| `resources/views` | Tampilan halaman HTML Blade |
| `resources/js/app.js` | Interaksi frontend, modal, filter, chat realtime |
| `resources/js/echo.js` | Konfigurasi Laravel Echo / Reverb |
| `database/migrations` | Struktur tabel database |
| `database/seeders/DatabaseSeeder.php` | Data awal untuk testing aplikasi |

## 3. Mulai dari Route

File pertama yang harus dibuka:

```text
routes/web.php
```

Gunakan:

```text
Ctrl + P -> routes/web.php
```

Di file ini ada tiga kelompok route utama.

### 3.1. Route karyawan

Lompat ke:

```text
Ctrl + G -> 181
```

Bagian ini berisi route dengan prefix `/employee`.

Logikanya:

```text
/employee/tickets          -> melihat daftar tiket karyawan
/employee/tickets/create   -> membuka form buat tiket
POST /employee/tickets     -> menyimpan tiket baru
/employee/chat             -> membuka chat dengan IT Support
/employee/profile          -> mengubah profil karyawan
```

Kode penting:

```php
Route::middleware('auth')->prefix('employee')->name('employee.')->group(function () {
    Route::get('/tickets', [EmployeeController::class, 'tickets'])->name('tickets.index');
    Route::post('/tickets', [EmployeeController::class, 'storeTicket'])->name('tickets.store');
    Route::patch('/tickets/{ticket}/cancel', [EmployeeController::class, 'cancelTicket'])->name('tickets.cancel');
    Route::patch('/tickets/{ticket}/confirm', [EmployeeController::class, 'confirmTicket'])->name('tickets.confirm');
    Route::get('/chat', [EmployeeController::class, 'chat'])->name('chat');
    Route::post('/chat', [EmployeeController::class, 'storeMessage'])->name('chat.store');
});
```

Cara membacanya:

1. Kalau user membuka `/employee/tickets`, Laravel menjalankan `EmployeeController::tickets()`.
2. Kalau user submit form buat tiket, Laravel menjalankan `EmployeeController::storeTicket()`.
3. Kalau user mengirim chat, Laravel menjalankan `EmployeeController::storeMessage()`.

### 3.2. Route IT Support

Lompat ke:

```text
Ctrl + G -> 199
```

Bagian ini memakai prefix `/support`.

Alur utamanya:

```text
/support/tickets        -> daftar tiket
/support/maintenance    -> catat maintenance
/support/reports        -> report harian
/support/devices        -> inventaris perangkat
/support/spareparts     -> stok sparepart
/support/access-points  -> data Wi-Fi / access point
/support/chat           -> chat
```

### 3.3. Route IT Manager

Lompat ke:

```text
Ctrl + G -> 250
```

IT Manager memakai banyak method yang sama dengan IT Support, tetapi mendapat tambahan:

```text
plot ticket
kelola hotel
kelola akun pengguna
tambah daftar kegiatan report
ekspor laporan manajemen bulanan
```

Penting dipahami:

```text
IT Manager tidak punya controller terpisah.
IT Manager memakai SupportController, lalu dibedakan memakai role `manager`.
```

## 4. Login dan Logout

Buka:

```text
app/Http/Controllers/AuthController.php
```

Lompat ke:

```text
Ctrl + G -> 18
```

Alur login:

```text
User isi email dan password
-> validasi input
-> Auth::attempt()
-> kalau gagal tampil pesan error
-> kalau berhasil session diperbarui
-> redirect ke dashboard
```

Kode utama:

```php
public function login(Request $request): RedirectResponse
{
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);

    if (! Auth::attempt($credentials)) {
        throw ValidationException::withMessages([
            'email' => 'Email atau password tidak sesuai.',
        ]);
    }

    $request->session()->regenerate();

    return redirect()->intended(route('dashboard'));
}
```

Maknanya:

1. `$request->validate()` memastikan email dan password wajib diisi.
2. `Auth::attempt($credentials)` mengecek data ke tabel users.
3. `session()->regenerate()` mencegah session fixation.
4. `redirect()->intended(route('dashboard'))` membawa user ke dashboard setelah login.

## 5. Model User dan Role

Buka:

```text
app/Models/User.php
```

Yang harus dipahami:

```text
User punya role: employee, support, manager.
Data profil tidak langsung disimpan di tabel users.
Profil dipisah ke tabel employees, it_supports, dan it_managers.
```

Lompat ke:

```text
Ctrl + G -> 42
```

Kode label role:

```php
public function roleLabel(): string
{
    return match ($this->role) {
        'manager' => 'Cluster IT Manager',
        'support' => 'Tim IT Support',
        default => 'Karyawan Unit Hotel',
    };
}
```

Lompat ke:

```text
Ctrl + G -> 76
```

Method `syncRoleProfile()` memastikan saat user dibuat atau role diubah, profilnya masuk ke tabel yang sesuai.

Logikanya:

```text
role manager  -> tabel it_managers
role support  -> tabel it_supports
role employee -> tabel employees
```

Relasi penting:

```php
public function tickets(): HasMany
{
    return $this->hasMany(Ticket::class);
}

public function assignedTickets(): HasMany
{
    return $this->hasMany(Ticket::class, 'assigned_to');
}

public function helpdeskNotifications(): HasMany
{
    return $this->hasMany(HelpdeskNotification::class);
}
```

Maknanya:

1. `tickets()` adalah tiket yang dibuat oleh user.
2. `assignedTickets()` adalah tiket yang ditugaskan ke IT Support.
3. `helpdeskNotifications()` adalah notifikasi milik user.

## 6. Model Ticket sebagai Pusat Sistem

Buka:

```text
app/Models/Ticket.php
```

Model ini penting karena hampir semua fitur berputar di tiket.

Status tiket:

```text
baru       -> tiket baru dibuat
proses     -> sedang dikerjakan IT Support
konfirmasi -> pekerjaan selesai, menunggu konfirmasi pembuat tiket
selesai    -> sudah dikonfirmasi selesai
batal      -> tiket dibatalkan
```

Relasi penting:

```php
public function reporter(): BelongsTo
{
    return $this->belongsTo(User::class, 'user_id');
}

public function assignee(): BelongsTo
{
    return $this->belongsTo(User::class, 'assigned_to');
}

public function messages(): HasMany
{
    return $this->hasMany(TicketMessage::class);
}

public function sparepartUsages(): HasMany
{
    return $this->hasMany(TicketSparepartUsage::class);
}
```

Cara memahaminya:

```text
reporter  = pembuat tiket
assignee  = petugas IT yang menangani
messages  = chat pada tiket
sparepartUsages = sparepart yang dipakai untuk tiket
```

## 7. Alur Karyawan

Buka:

```text
app/Http/Controllers/EmployeeController.php
```

### 7.1. Karyawan melihat daftar tiket

Lompat ke:

```text
Ctrl + G -> 21
```

Method:

```php
public function tickets(Request $request): View
```

Alurnya:

```text
cek role harus employee
-> ambil filter dari query URL
-> ambil tiket milik user login
-> filter berdasarkan kode tiket, staff, hotel, departemen, laporan, tanggal, jam, status
-> urutkan pin lebih dulu
-> paginate 10 data
-> kirim ke view employee.tickets.index
```

Bagian paling penting:

```php
$tickets = $user->tickets()
    ->with('assignee')
    ->when($filters['ticket_code'], fn ($query, string $value) => $query->where('ticket_code', 'like', "%{$value}%"))
    ->when($filters['hotel'], fn ($query, string $value) => $query->whereHotelName("%{$value}%", 'like'))
    ->when($filters['status'], fn ($query, string $value) => $query->where('status', $value))
    ->orderBy('is_pinned', 'desc')
    ->orderBy('reported_at', $sort === 'oldest' ? 'asc' : 'desc')
    ->paginate(10)
    ->withQueryString();
```

Yang perlu diperhatikan:

```text
$user->tickets()
```

berarti karyawan hanya melihat tiket miliknya sendiri.

### 7.2. Karyawan membuat tiket

Lompat ke:

```text
Ctrl + G -> 70
```

Alurnya:

```text
validasi laporan, tanggal, deskripsi
-> ambil hotel dan department dari profil user
-> buat kode tiket otomatis
-> simpan tiket status baru
-> kirim notifikasi ke pembuat tiket
-> kirim notifikasi ke support dan manager
```

Kode kunci:

```php
$ticket = Ticket::create($validated + [
    'ticket_code' => $this->nextTicketCode(),
    'user_id' => $request->user()->id,
    'assigned_to' => null,
    'status' => 'baru',
]);
```

Maknanya:

1. `ticket_code` dibuat otomatis seperti `T1`, `T2`, dan seterusnya.
2. `user_id` adalah id karyawan pembuat tiket.
3. `assigned_to` masih kosong karena belum ditangani.
4. `status` awal selalu `baru`.

### 7.3. Karyawan mengonfirmasi tiket selesai

Lompat ke:

```text
Ctrl + G -> 142
```

Alurnya:

```text
cek role employee
-> cek tiket milik karyawan tersebut
-> hanya boleh konfirmasi jika status tiket = konfirmasi
-> ubah status menjadi selesai
-> isi confirmed_at dan resolved_at
-> kirim notifikasi
```

Bagian penting:

```php
if ($ticket->status !== 'konfirmasi') {
    return redirect()
        ->route('employee.tickets.show', $ticket)
        ->withErrors(['status' => 'Tiket belum berada pada status Konfirmasi.']);
}

$ticket->update([
    'status' => 'selesai',
    'confirmed_at' => now(),
    'resolved_at' => $ticket->resolved_at ?? now(),
]);
```

### 7.4. Karyawan chat dengan IT Support

Lompat ke:

```text
Ctrl + G -> 185
```

Method `chat()` menampilkan halaman chat. Method `storeMessage()` menyimpan chat.

Lompat ke:

```text
Ctrl + G -> 241
```

Alurnya:

```text
validasi ticket_code, support_id, message
-> cari tiket berdasarkan kode tiket
-> pastikan tiket milik karyawan login
-> chat hanya boleh saat status proses
-> pastikan support_id adalah petugas yang menangani tiket
-> simpan TicketMessage
-> buat notifikasi chat
-> broadcast realtime ChatMessageCreated
```

Poin penting:

```php
if ($ticket->status !== 'proses') {
    return redirect()
        ->route('employee.chat', ['ticket' => $ticket->ticket_code, 'support_id' => $validated['support_id']])
        ->withErrors(['message' => 'Chat hanya dapat digunakan saat tiket berstatus Proses.']);
}
```

Artinya chat baru aktif ketika tiket sedang dikerjakan.

## 8. Alur IT Support

Buka:

```text
app/Http/Controllers/SupportController.php
```

### 8.1. IT Support melihat daftar tiket

Lompat ke:

```text
Ctrl + G -> 37
```

Alurnya:

```text
cek role support atau manager
-> ambil filter pencarian
-> ambil semua tiket
-> filter berdasarkan kode tiket, staff, hotel, department, report, tanggal, jam, status
-> urutkan pin dan tanggal
-> tampilkan ke support.tickets.index
```

Perbedaan dengan karyawan:

```text
Karyawan: hanya melihat tiket miliknya sendiri.
Support/Manager: dapat melihat tiket secara umum.
```

### 8.2. IT Support mengambil atau menyelesaikan tiket

Lompat ke:

```text
Ctrl + G -> 215
```

Method:

```php
public function confirmTicket(Request $request, Ticket $ticket): RedirectResponse
```

Walaupun namanya `confirmTicket`, method ini menangani beberapa kondisi.

#### Kondisi 1: tiket masih baru

```php
if ($ticket->status === 'baru') {
    $ticket->update([
        'assigned_to' => $request->user()->id,
        'status' => 'proses',
    ]);
}
```

Maknanya:

```text
IT Support menekan tombol proses
-> tiket diambil oleh dirinya sendiri
-> status berubah dari baru ke proses
```

#### Kondisi 2: tiket sedang proses

```php
$this->consumeTicketSpareparts($ticket, $validated['spareparts'] ?? []);

$ticket->update([
    'status' => 'konfirmasi',
    'action_note' => $validated['action_note'] ?? $ticket->action_note,
    'resolved_at' => now(),
]);
```

Maknanya:

```text
IT Support selesai menangani tiket
-> sparepart yang dipakai dikurangi stoknya
-> catatan penyelesaian disimpan
-> status berubah menjadi konfirmasi
-> karyawan perlu konfirmasi selesai
```

#### Kondisi 3: tiket konfirmasi internal

Jika tiket dibuat oleh IT Support atau IT Manager sendiri, pembuatnya bisa mengonfirmasi sendiri.

```php
if ($ticket->status === 'konfirmasi') {
    abort_unless($this->canConfirmInternalTicket($ticket, $request->user()), 403);

    $ticket->update([
        'status' => 'selesai',
        'confirmed_at' => now(),
        'resolved_at' => $ticket->resolved_at ?? now(),
    ]);
}
```

### 8.3. Pembatasan siapa yang boleh menangani tiket

Lompat ke:

```text
Ctrl + G -> 1295
```

Method:

```php
private function authorizeTicketHandler(Ticket $ticket): void
```

Alurnya:

```text
boleh jika tiket baru dan belum ada petugas
atau tiket memang ditugaskan ke user login
atau tiket internal menunggu konfirmasi pembuatnya
```

Kode:

```php
abort_unless(
    ($ticket->status === 'baru' && $ticket->assigned_to === null)
        || $ticket->assigned_to === auth()->id()
        || $this->canConfirmInternalTicket($ticket, auth()->user()),
    403,
);
```

Ini penting untuk keamanan, supaya petugas lain tidak sembarangan mengubah tiket yang sudah dipegang orang lain.

### 8.4. Maintenance perangkat

Lompat ke:

```text
Ctrl + G -> 290
```

Alurnya:

```text
validasi data maintenance
-> simpan MaintenanceRecord
-> jika terkait device inventory, update status perangkat
-> jika memakai sparepart, stok sparepart dikurangi
-> simpan histori perubahan sparepart
```

File model yang terkait:

```text
app/Models/MaintenanceRecord.php
app/Models/DeviceInventory.php
app/Models/Sparepart.php
app/Models/SparepartHistory.php
```

### 8.5. Report harian

Lompat ke:

```text
Ctrl + G -> 394
```

Alurnya:

```text
IT Support mengisi report harian
-> data divalidasi di reportPayload()
-> user_id disimpan sebagai pembuat report
-> data masuk ke tabel daily_reports
```

Lompat ke payload:

```text
Ctrl + G -> 2326
```

Bagian penting:

```php
$validated['recorded_at'] = Carbon::parse($validated['work_date'])->setTimeFrom($timeSource);
$validated['department'] = $request->user()?->department ?: 'IT Support';
```

Maknanya:

1. `work_date` adalah tanggal pekerjaan.
2. `recorded_at` menyimpan tanggal kerja dengan jam pencatatan.
3. department otomatis mengikuti profil user.

### 8.6. Inventaris perangkat

Lompat ke:

```text
Ctrl + G -> 540
```

Method `devices()` menampilkan daftar inventaris.

Lompat ke:

```text
Ctrl + G -> 2393
```

Method `devicePayload()` memvalidasi form tambah/edit perangkat.

Alurnya:

```text
form perangkat
-> validasi hotel, department, staff, tipe, status, spesifikasi
-> simpan ke DeviceInventory
```

Model:

```text
app/Models/DeviceInventory.php
```

### 8.7. Sparepart dan stok

Lompat ke:

```text
Ctrl + G -> 636
```

Alur sparepart:

```text
/support/spareparts
-> melihat ringkasan stok semua hotel

/support/spareparts/{hotel}
-> melihat sparepart per hotel dan histori perubahannya

storeSparepart()
-> menambah stok/item sparepart

updateSparepart()
-> mengubah detail sparepart

destroySparepart()
-> menghapus sparepart
```

Lompat ke:

```text
Ctrl + G -> 2464
```

Method `recordSparepartHistory()` menyimpan jejak perubahan:

```php
SparepartHistory::create([
    'sparepart_id' => $sparepart->exists ? $sparepart->id : null,
    'user_id' => auth()->id(),
    'hotel' => $sparepart->hotel,
    'activity' => $activity,
    'sparepart_name' => $sparepart->name,
    'before' => $before,
    'after' => $after,
]);
```

## 9. Alur IT Manager

IT Manager memakai `SupportController`, sama seperti IT Support, tetapi method tertentu hanya boleh dipakai role manager.

### 9.1. Plotting tiket

Lompat ke:

```text
Ctrl + G -> 160
```

Alurnya:

```text
manager memilih tiket baru
-> manager memilih IT Support
-> sistem cek tiket belum ditangani
-> assigned_to diisi id IT Support
-> status berubah menjadi proses
-> notifikasi dikirim ke IT Support dan pembuat tiket
```

Bagian penting:

```php
abort_unless($request->user()?->role === 'manager', 403);

if ($ticket->assigned_to || $ticket->status !== 'baru') {
    return redirect()
        ->route($this->routeName('tickets.index'))
        ->withErrors(['ticket' => "Tiket #{$ticket->ticket_code} sudah ditangani dan tidak dapat diplot ulang."]);
}
```

Maknanya:

1. Hanya manager yang boleh plotting.
2. Tiket yang sudah diproses tidak boleh diplot ulang.

### 9.2. Kelola hotel

Lompat ke:

```text
Ctrl + G -> 981
```

Alurnya:

```text
manager melihat daftar hotel
-> tambah hotel
-> edit hotel
-> hapus hotel jika belum dipakai data lain
```

Lompat ke:

```text
Ctrl + G -> 2651
```

Method `hotelUsageCount()` menghitung apakah hotel masih dipakai oleh tiket, report, device, sparepart, access point, atau profil user.

### 9.3. Kelola akun

Lompat ke:

```text
Ctrl + G -> 1055
```

Alurnya:

```text
manager melihat akun karyawan dan IT Support
-> filter berdasarkan hotel, role, keyword
-> tambah akun
-> edit akun
-> hapus akun
```

Lompat ke:

```text
Ctrl + G -> 2665
```

Method `accountPayload()` adalah validasi utama akun.

Penting:

```php
if ($validated['role'] === 'support') {
    $validated['hotel_unit'] = 'Waringin Hospitality';
    $validated['department'] = 'IT Support';
} else {
    $request->validate([
        'hotel_unit' => ['required', 'string', 'max:255'],
    ]);
}
```

Maknanya:

```text
IT Support otomatis berada di Waringin Hospitality.
Karyawan wajib punya unit hotel.
```

### 9.4. Export laporan manajemen bulanan

Lompat ke:

```text
Ctrl + G -> 518
```

Alurnya:

```text
manager/support memilih hotel, bulan, tahun
-> validasi input
-> ambil report harian pada bulan tersebut
-> ambil tiket selesai/konfirmasi pada bulan tersebut
-> ambil inventaris perangkat hotel
-> ambil access point hotel
-> generate file .xlsx
```

Lompat ke:

```text
Ctrl + G -> 1485
```

Method `monthlyManagementWorkbook()` menyatukan data menjadi tiga sheet:

```text
REPORT KERJA
INVENTORY PC LAPTOP
INVENTORY WIFI
```

## 10. Realtime Chat dan Notifikasi

Ada tiga bagian yang perlu dibuka.

### 10.1. Event chat

Buka:

```text
app/Events/ChatMessageCreated.php
```

Alurnya:

```text
TicketMessage dibuat
-> event ChatMessageCreated dikirim
-> event masuk ke private channel user penerima
-> browser penerima menangkap event
-> chat muncul tanpa reload
```

Channel:

```php
return new PrivateChannel('users.'.$this->message->receiver_id.'.chat');
```

### 10.2. Event notifikasi

Buka:

```text
app/Events/HelpdeskNotificationCreated.php
```

Alurnya:

```text
HelpdeskNotification dibuat
-> otomatis broadcast ke user tujuan
-> browser menampilkan notifikasi baru
```

### 10.3. Izin channel realtime

Buka:

```text
routes/channels.php
```

Kode:

```php
Broadcast::channel('users.{id}.chat', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
```

Maknanya:

```text
User hanya boleh mendengar channel chat miliknya sendiri.
```

### 10.4. JavaScript listener realtime

Buka:

```text
resources/js/app.js
```

Lompat ke:

```text
Ctrl + G -> 995
```

Kode ini mendengarkan event realtime:

```javascript
if (realtimeUserId && window.Echo) {
    window.Echo.private(`users.${realtimeUserId}.notifications`)
        .listen('.helpdesk.notification.created', appendNotification);

    window.Echo.private(`users.${realtimeUserId}.chat`)
        .listen('.chat.message.created', (event) => {
            if (isCurrentChatConversation(event)) {
                appendIncomingChatMessage(event);
                markCurrentChatRead();
                return;
            }

            showChatUnreadDot();
        });
}
```

Maknanya:

1. Browser login sebagai user tertentu.
2. Browser subscribe ke channel notifikasi dan chat miliknya.
3. Kalau chat yang masuk adalah percakapan yang sedang dibuka, pesan langsung ditampilkan.
4. Kalau bukan percakapan yang sedang dibuka, muncul tanda chat belum dibaca.

## 11. Hubungan View Blade dan Controller

Controller biasanya mengembalikan view seperti ini:

```php
return view('employee.tickets.index', [
    'tickets' => $tickets,
    'sort' => $sort,
    'filters' => $filters,
]);
```

Artinya file yang dibuka adalah:

```text
resources/views/employee/tickets/index.blade.php
```

Aturan mengubah nama view menjadi path file:

```text
employee.tickets.index
-> resources/views/employee/tickets/index.blade.php

support.tickets.action
-> resources/views/support/tickets/action.blade.php

support.reports.form
-> resources/views/support/reports/form.blade.php
```

Cara mencari view:

```text
Ctrl + P -> ketik employee/tickets/index
```

## 12. JavaScript Interaksi Halaman

Buka:

```text
resources/js/app.js
```

Bagian penting:

| Fitur | Baris awal |
| --- | --- |
| Dialog konfirmasi tombol hapus/logout/simpan | `61` |
| Filter periode dashboard | `449` |
| Notifikasi dropdown | `536` |
| Popover pemakaian sparepart pada tiket | `745` |
| Chat realtime | `921` |

Contoh hubungan Blade dan JS:

```html
<button data-confirm data-confirm-title="Hapus Report">
```

akan diproses oleh JavaScript:

```javascript
document.querySelectorAll('[data-confirm]').forEach((trigger) => {
    trigger.addEventListener('click', (event) => {
        event.preventDefault();
        openConfirmDialog(trigger);
    });
});
```

Artinya:

```text
Semua elemen HTML yang punya atribut data-confirm akan memakai dialog konfirmasi yang sama.
```

## 13. Database dan Migrasi

Buka folder:

```text
database/migrations
```

File penting:

| File | Isi |
| --- | --- |
| `0001_01_01_000000_create_users_table.php` | Tabel users |
| `2026_05_27_000002_create_helpdesk_ticket_tables.php` | Tabel tickets, notifications, ticket_messages |
| `2026_05_28_000002_create_support_feature_tables.php` | Report, device inventory, sparepart, maintenance, access point |
| `2026_05_29_000013_create_hotels_table.php` | Tabel hotels |
| `2026_05_31_000015_create_role_profile_tables.php` | Tabel it_managers, it_supports, employees |
| `2026_05_31_000017_replace_hotel_names_with_foreign_keys_and_track_ticket_spareparts.php` | Relasi hotel_id dan penggunaan sparepart pada tiket |
| `2026_05_31_000018_add_indexes_for_helpdesk_queries.php` | Index agar query lebih cepat |

Cara membaca migrasi:

```php
Schema::create('tickets', function (Blueprint $table) {
    $table->id();
    $table->string('ticket_code')->unique();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
    $table->enum('status', ['baru', 'proses', 'konfirmasi', 'selesai', 'batal', 'dikembalikan'])->default('baru');
});
```

Maknanya:

1. `ticket_code` unik, tidak boleh sama.
2. `user_id` mengarah ke pembuat tiket.
3. `assigned_to` mengarah ke petugas IT.
4. `status` dibatasi hanya pada daftar status yang ditentukan.

## 14. Data Awal Seeder

Buka:

```text
database/seeders/DatabaseSeeder.php
```

Seeder membuat data awal:

```text
manager@waringin.test
support@waringin.test
karyawan@waringin.test
```

Password default:

```text
password123
```

Seeder juga membuat contoh:

```text
hotel
tiket
notifikasi
chat
report
device inventory
sparepart
access point
```

File ini bagus untuk belajar karena terlihat contoh data yang dipakai aplikasi.

## 15. Urutan Belajar yang Disarankan

Ikuti urutan ini agar mudah:

1. `routes/web.php`
2. `AuthController.php`
3. `User.php`
4. `Ticket.php`
5. `EmployeeController.php`
6. `SupportController.php` bagian tiket dulu
7. `resources/views/employee/tickets`
8. `resources/views/support/tickets`
9. `TicketMessage.php`, `ChatMessageCreated.php`, `routes/channels.php`, `resources/js/app.js`
10. `SupportController.php` bagian maintenance, report, device, sparepart, access point
11. `SupportController.php` bagian hotel dan account
12. `database/migrations`
13. `DatabaseSeeder.php`

Jangan mulai dari `SupportController.php` langsung dari atas sampai bawah dalam sekali baca. File itu besar, jadi lebih mudah dibaca per fitur.

## 16. Cara Praktik Memahami Satu Fitur

Contoh fitur: karyawan membuat tiket.

Langkah:

1. Buka `routes/web.php`.
2. Cari route:

```php
Route::post('/tickets', [EmployeeController::class, 'storeTicket'])->name('tickets.store');
```

3. Buka `EmployeeController.php`.
4. Lompat ke `storeTicket()`.
5. Baca validasi.
6. Baca `Ticket::create()`.
7. Tekan `F12` pada `Ticket` untuk melihat model.
8. Buka view form:

```text
resources/views/employee/tickets/create.blade.php
```

9. Cocokkan nama input di form dengan validasi controller:

```text
report
reported_at
description
```

Kalau nama input di Blade sama dengan validasi di controller, berarti data dari form itulah yang diproses.

## 17. Ringkasan Alur Sistem

### 17.1. Alur tiket normal

```text
Karyawan membuat tiket
-> status baru
-> IT Manager bisa plotting ke IT Support
-> atau IT Support mengambil tiket sendiri
-> status proses
-> IT Support mengerjakan dan mengisi catatan
-> status konfirmasi
-> karyawan mengonfirmasi selesai
-> status selesai
```

### 17.2. Alur chat

```text
Tiket harus status proses
-> pengirim membuat TicketMessage
-> sistem membuat notifikasi chat
-> event ChatMessageCreated dikirim
-> browser penerima menerima event
-> pesan tampil realtime
```

### 17.3. Alur sparepart

```text
IT Support memilih sparepart saat menyelesaikan tiket atau maintenance
-> stok sparepart dikurangi
-> histori perubahan disimpan
-> penggunaan sparepart pada tiket tersimpan
```

### 17.4. Alur manager

```text
Manager login
-> melihat dashboard dan beban tiket PIC
-> plotting tiket ke support
-> mengelola hotel
-> mengelola akun karyawan/support
-> melihat dan mengekspor laporan bulanan
```

## 18. Tips Saat Menjelaskan ke Dosen Penguji

Gunakan pola jawaban seperti ini:

```text
Pak/Bu, alur ini dimulai dari route di routes/web.php.
Route tersebut memanggil method di controller.
Controller melakukan validasi, mengecek role, lalu menyimpan atau mengambil data melalui model.
Setelah itu data dikirim ke view Blade.
Untuk chat dan notifikasi, setelah data tersimpan sistem men-trigger event broadcast sehingga browser penerima bisa menerima update realtime.
```

Contoh jawaban untuk fitur tiket:

```text
Saat karyawan membuat tiket, request masuk ke EmployeeController::storeTicket().
Method ini memvalidasi laporan, tanggal, dan deskripsi.
Hotel dan department diambil dari profil karyawan, lalu sistem membuat ticket_code otomatis.
Tiket disimpan dengan status awal baru.
Setelah itu sistem membuat notifikasi untuk karyawan, IT Support, dan IT Manager.
```

## 19. Dokumen Pendukung

Baca juga:

```text
docs/lampiran-kode-penting-web-helpdesk.md
docs/class-diagram-web-helpdesk.md
docs/class-diagram-web-helpdesk.puml
```

`lampiran-kode-penting-web-helpdesk.md` berisi potongan kode yang cocok dimasukkan ke lampiran skripsi.

`class-diagram-web-helpdesk.md` dan `.puml` membantu memahami hubungan antar class/model.

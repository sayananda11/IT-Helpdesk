# Lampiran Kode Program Penting Web Helpdesk

## A. Tujuan Lampiran

Lampiran ini memuat bagian kode yang paling penting untuk menjelaskan implementasi sistem web helpdesk. Kode dipilih berdasarkan alur bisnis utama, yaitu autentikasi, pengelolaan tiket, plotting tiket, penyelesaian tiket, chat realtime, notifikasi, maintenance, report harian, inventaris perangkat, sparepart, access point, hotel, dan akun pengguna.

Kode sumber lengkap tetap tersedia pada proyek Laravel. Lampiran ini sengaja tidak menyalin seluruh file agar bagian yang ditampilkan tetap relevan dan mudah dibaca. Beberapa potongan kode diringkas tanpa mengubah inti alurnya. Gunakan lokasi sumber yang dicantumkan apabila lampiran memerlukan isi method secara utuh.

## B. Pemetaan Seluruh Alur Pengguna

### B.1. Alur Karyawan

| No. | Alur | Method utama | Lokasi kode |
| --- | --- | --- | --- |
| 1 | Login dan logout | `AuthController::login()`, `AuthController::logout()` | `app/Http/Controllers/AuthController.php` |
| 2 | Melihat dashboard dan ringkasan tiket | Route `dashboard`, route `dashboard.ticket-summary` | `routes/web.php` |
| 3 | Melihat, mencari, dan memfilter tiket milik sendiri | `EmployeeController::tickets()` | `app/Http/Controllers/EmployeeController.php:21` |
| 4 | Membuat laporan tiket | `EmployeeController::storeTicket()` | `app/Http/Controllers/EmployeeController.php:70` |
| 5 | Melihat detail dan aksi tiket | `ticketDetail()`, `ticketAction()` | `app/Http/Controllers/EmployeeController.php:103` |
| 6 | Membatalkan tiket | `cancelTicket()` | `app/Http/Controllers/EmployeeController.php:123` |
| 7 | Mengonfirmasi tiket selesai | `confirmTicket()` | `app/Http/Controllers/EmployeeController.php:142` |
| 8 | Menyematkan tiket penting | `togglePin()` | `app/Http/Controllers/EmployeeController.php:169` |
| 9 | Chat dengan IT Support berdasarkan tiket | `chat()`, `storeMessage()` | `app/Http/Controllers/EmployeeController.php:185` |
| 10 | Membaca notifikasi dan memperbarui profil | `readNotifications()`, `updateProfile()` | `app/Http/Controllers/EmployeeController.php:277` |

### B.2. Alur IT Support

| No. | Alur | Method utama | Lokasi kode |
| --- | --- | --- | --- |
| 1 | Melihat seluruh tiket dan mengambil tiket baru | `tickets()`, `confirmTicket()` | `app/Http/Controllers/SupportController.php:37` |
| 2 | Mengubah tiket dari baru, proses, konfirmasi, hingga selesai | `confirmTicket()` | `app/Http/Controllers/SupportController.php:215` |
| 3 | Membatalkan tiket dengan catatan tindakan | `cancelTicket()` | `app/Http/Controllers/SupportController.php:192` |
| 4 | Chat dengan karyawan atau sesama tim IT | `chat()`, `storeMessage()` | `app/Http/Controllers/SupportController.php:741` |
| 5 | Mencatat maintenance perangkat dan pemakaian sparepart | `storeMaintenance()` | `app/Http/Controllers/SupportController.php:290` |
| 6 | Membuat, memperbarui, menghapus, dan mengekspor report harian | `storeReport()`, `updateReport()`, `destroyReport()`, `exportReportsExcel()` | `app/Http/Controllers/SupportController.php:394` |
| 7 | Mengelola inventaris perangkat | `storeDevice()`, `updateDevice()`, `destroyDevice()` | `app/Http/Controllers/SupportController.php:576` |
| 8 | Mengelola stok sparepart dan histori perubahan | `storeSparepart()`, `updateSparepart()`, `destroySparepart()` | `app/Http/Controllers/SupportController.php:684` |
| 9 | Mengelola access point | `storeAccessPoint()`, `updateAccessPoint()`, `destroyAccessPoint()` | `app/Http/Controllers/SupportController.php:921` |

### B.3. Alur IT Manager

IT Manager menggunakan seluruh fitur IT Support dan memiliki tambahan kewenangan berikut.

| No. | Alur | Method utama | Lokasi kode |
| --- | --- | --- | --- |
| 1 | Plotting tiket baru kepada IT Support | `plotTicket()` | `app/Http/Controllers/SupportController.php:160` |
| 2 | Melihat beban tiket aktif setiap PIC pada dashboard | Query `$picTickets` | `routes/web.php` |
| 3 | Chat internal dengan IT Support | `chat()`, `storeMessage()` | `app/Http/Controllers/SupportController.php:741` |
| 4 | Mengekspor laporan manajemen bulanan | `exportMonthlyManagement()` | `app/Http/Controllers/SupportController.php:518` |
| 5 | Menambah daftar kegiatan report | `storeReportActivity()` | `app/Http/Controllers/SupportController.php:407` |
| 6 | Mengelola data hotel | `hotelsManager()`, `storeHotel()`, `updateHotel()`, `destroyHotel()` | `app/Http/Controllers/SupportController.php:981` |
| 7 | Mengelola akun karyawan dan IT Support | `accounts()`, `storeAccount()`, `updateAccount()`, `destroyAccount()` | `app/Http/Controllers/SupportController.php:1055` |

## C. Pembagian Route Berdasarkan Peran

Route menggunakan middleware `auth`. Setiap kelompok URL dipisahkan berdasarkan peran supaya alur navigasi lebih terstruktur.

Sumber: `routes/web.php`

```php
Route::middleware('auth')->prefix('employee')->name('employee.')->group(function () {
    Route::get('/tickets', [EmployeeController::class, 'tickets'])->name('tickets.index');
    Route::post('/tickets', [EmployeeController::class, 'storeTicket'])->name('tickets.store');
    Route::patch('/tickets/{ticket}/cancel', [EmployeeController::class, 'cancelTicket'])->name('tickets.cancel');
    Route::patch('/tickets/{ticket}/confirm', [EmployeeController::class, 'confirmTicket'])->name('tickets.confirm');
    Route::get('/chat', [EmployeeController::class, 'chat'])->name('chat');
    Route::post('/chat', [EmployeeController::class, 'storeMessage'])->name('chat.store');
});

Route::middleware('auth')->prefix('support')->name('support.')->group(function () {
    Route::get('/tickets', [SupportController::class, 'tickets'])->name('tickets.index');
    Route::patch('/tickets/{ticket}/confirm', [SupportController::class, 'confirmTicket'])->name('tickets.confirm');
    Route::post('/maintenance', [SupportController::class, 'storeMaintenance'])->name('maintenance.store');
    Route::post('/reports', [SupportController::class, 'storeReport'])->name('reports.store');
    Route::post('/devices', [SupportController::class, 'storeDevice'])->name('devices.store');
    Route::post('/spareparts/{hotel}', [SupportController::class, 'storeSparepart'])->name('spareparts.store');
    Route::post('/chat', [SupportController::class, 'storeMessage'])->name('chat.store');
    Route::post('/access-points', [SupportController::class, 'storeAccessPoint'])->name('access-points.store');
});

Route::middleware('auth')->prefix('manager')->name('manager.')->group(function () {
    Route::patch('/tickets/{ticket}/plot', [SupportController::class, 'plotTicket'])->name('tickets.plot');
    Route::get('/reports/export/monthly', [SupportController::class, 'exportMonthlyManagement'])->name('reports.export.monthly');
    Route::post('/reports/activities', [SupportController::class, 'storeReportActivity'])->name('reports.activities.store');
    Route::post('/hotels', [SupportController::class, 'storeHotel'])->name('hotels.store');
    Route::post('/accounts', [SupportController::class, 'storeAccount'])->name('accounts.store');
});
```

## D. Autentikasi Pengguna

Method `login()` melakukan validasi email dan password, autentikasi, serta regenerasi sesi. Method `logout()` menghapus sesi aktif dan membuat ulang token CSRF.

Sumber: `app/Http/Controllers/AuthController.php`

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

public function logout(Request $request): RedirectResponse
{
    Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
}
```

## E. Model Tiket dan Status Penanganan

Model `Ticket` menjadi pusat alur helpdesk. Relasi model menghubungkan pembuat tiket, petugas yang menangani tiket, pesan chat, notifikasi, dan pemakaian sparepart.

Sumber: `app/Models/Ticket.php`

```php
class Ticket extends Model
{
    use BelongsToHotel, HasFactory;

    protected $fillable = [
        'ticket_code',
        'user_id',
        'assigned_to',
        'report',
        'department',
        'hotel_id',
        'hotel',
        'description',
        'action_note',
        'status',
        'is_pinned',
        'reported_at',
        'resolved_at',
        'confirmed_at',
    ];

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

    public function statusLabel(): string
    {
        return match ($this->status) {
            'baru' => 'Baru',
            'proses' => 'Proses',
            'konfirmasi' => 'Konfirmasi',
            'selesai' => 'Selesai',
            'batal' => 'Batal',
            'dikembalikan' => 'Dikembalikan',
            default => ucfirst($this->status),
        };
    }
}
```

Urutan status tiket yang digunakan pada sistem:

```text
baru -> proses -> konfirmasi -> selesai
  |       |
  +-------+-> batal
```

## F. Alur Karyawan Membuat Tiket

Karyawan memasukkan laporan masalah. Sistem mengambil hotel dan departemen dari profil karyawan, membuat kode tiket, menyimpan tiket dengan status `baru`, lalu mengirim notifikasi.

Sumber: `app/Http/Controllers/EmployeeController.php:70`

```php
public function storeTicket(Request $request): RedirectResponse
{
    $this->authorizeEmployee();

    $validated = $request->validate([
        'report' => ['required', 'string', 'max:255'],
        'reported_at' => ['required', 'date'],
        'description' => ['required', 'string', 'max:2000'],
    ]);

    $validated['hotel'] = $request->user()->hotel_unit;
    $validated['department'] = $request->user()->department;
    $validated['reported_at'] = Carbon::parse($validated['reported_at'])
        ->setTimeFrom(now());

    $ticket = Ticket::create($validated + [
        'ticket_code' => $this->nextTicketCode(),
        'user_id' => $request->user()->id,
        'assigned_to' => null,
        'status' => 'baru',
    ]);

    $this->notify(
        $request->user(),
        $ticket,
        'ticket_created',
        'Tiket berhasil dibuat',
        "Tiket #{$ticket->ticket_code} telah dibuat dan masuk ke antrian IT Support."
    );
    $this->notifyTicketQueue($request->user(), $ticket);

    return redirect()
        ->route('employee.tickets.index')
        ->with('status', 'Tiket berhasil dibuat.');
}
```

## G. Alur IT Manager Melakukan Plotting Tiket

IT Manager memilih IT Support yang akan menangani tiket baru. Sistem menolak plotting ulang apabila tiket sudah memiliki petugas atau tidak lagi berstatus `baru`.

Sumber: `app/Http/Controllers/SupportController.php:160`

```php
public function plotTicket(Request $request, Ticket $ticket): RedirectResponse
{
    abort_unless($request->user()?->role === 'manager', 403);

    if ($ticket->assigned_to || $ticket->status !== 'baru') {
        return redirect()
            ->route($this->routeName('tickets.index'))
            ->withErrors(['ticket' => "Tiket #{$ticket->ticket_code} sudah ditangani dan tidak dapat diplot ulang."]);
    }

    $validated = $request->validate([
        'assigned_to' => ['required', Rule::exists('users', 'id')->where('role', 'support')],
        'note' => ['nullable', 'string', 'max:500'],
    ]);

    $support = User::where('role', 'support')->findOrFail($validated['assigned_to']);
    $ticket->update([
        'assigned_to' => $support->id,
        'status' => 'proses',
    ]);

    $message = $validated['note'] ?: 'Segera dikerjakan.';
    $this->notify($support, $ticket, 'ticket_assigned', 'Plotting tiket baru',
        "Tiket #{$ticket->ticket_code} diplot kepada Anda. {$message}");

    if ($ticket->reporter && $ticket->reporter->id !== $request->user()->id) {
        $this->notify($ticket->reporter, $ticket, 'ticket_processed', 'Tiket mulai diproses',
            "Tiket #{$ticket->ticket_code} diplot kepada {$support->name} dan mulai diproses.");
    }

    return redirect()
        ->route($this->routeName('tickets.index'))
        ->with('status', "Tiket #{$ticket->ticket_code} berhasil diplot ke {$support->name}.");
}
```

## H. Alur IT Support Menangani Tiket

Satu method menangani perpindahan status tiket. Ketika tiket masih `baru`, petugas mengambil tiket dan status menjadi `proses`. Setelah pekerjaan selesai, status berubah menjadi `konfirmasi` agar pembuat tiket dapat memastikan hasil penanganan. Tiket internal yang dibuat oleh IT Support atau IT Manager dapat dikonfirmasi oleh pembuatnya sendiri.

Sumber: `app/Http/Controllers/SupportController.php:215`

```php
public function confirmTicket(Request $request, Ticket $ticket): RedirectResponse
{
    $this->authorizeTicketHandler($ticket);

    $validated = $request->validate([
        'spareparts' => ['nullable', 'array'],
        'spareparts.*' => ['nullable', 'integer', 'min:0'],
        'action_note' => ['nullable', 'string', 'max:2000'],
    ]);

    if ($ticket->status === 'baru') {
        $ticket->update([
            'assigned_to' => $request->user()->id,
            'status' => 'proses',
        ]);

        if ($ticket->reporter && $ticket->reporter->id !== $request->user()->id) {
            $this->notify($ticket->reporter, $ticket, 'ticket_processed',
                'Tiket mulai diproses',
                "Tiket #{$ticket->ticket_code} mulai diproses oleh {$request->user()->name}.");
        }

        return redirect()
            ->route($this->routeName('tickets.show'), $ticket)
            ->with('status', "Tiket #{$ticket->ticket_code} masuk proses.");
    }

    if ($ticket->status === 'konfirmasi') {
        abort_unless($this->canConfirmInternalTicket($ticket, $request->user()), 403);

        $ticket->update([
            'status' => 'selesai',
            'confirmed_at' => now(),
            'resolved_at' => $ticket->resolved_at ?? now(),
        ]);

        return redirect()
            ->route($this->routeName('tickets.show'), $ticket)
            ->with('status', "Tiket #{$ticket->ticket_code} berhasil dikonfirmasi selesai.");
    }

    abort_unless($ticket->status === 'proses', 403);

    $this->consumeTicketSpareparts($ticket, $validated['spareparts'] ?? []);

    $ticket->update([
        'status' => 'konfirmasi',
        'action_note' => $validated['action_note'] ?? $ticket->action_note,
        'resolved_at' => now(),
    ]);

    if ($ticket->reporter && $ticket->reporter->id !== $request->user()->id) {
        $this->notify($ticket->reporter, $ticket, 'ticket_confirmation',
            'Tiket menunggu konfirmasi',
            "Tiket #{$ticket->ticket_code} telah ditangani dan menunggu konfirmasi Anda.");
    }

    return redirect()
        ->route($this->routeName('tickets.show'), $ticket);
}
```

## I. Alur Karyawan Mengonfirmasi Penyelesaian

Karyawan hanya dapat menutup tiket yang telah berstatus `konfirmasi`. Sistem menyimpan waktu konfirmasi dan waktu penyelesaian.

Sumber: `app/Http/Controllers/EmployeeController.php:142`

```php
public function confirmTicket(Request $request, Ticket $ticket): RedirectResponse
{
    $this->authorizeEmployee();
    $this->authorizeTicket($ticket);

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

    $this->notify(auth()->user(), $ticket, 'ticket_confirmed',
        'Tiket selesai',
        "Tiket #{$ticket->ticket_code} telah dikonfirmasi selesai.");

    return redirect()
        ->route('employee.tickets.show', $ticket)
        ->with('status', "Tiket #{$ticket->ticket_code} berhasil dikonfirmasi selesai.");
}
```

## J. Validasi Hak Akses Penanganan Tiket

Method berikut mencegah petugas lain mengubah tiket yang sudah ditangani oleh petugas tertentu. IT Manager tetap menggunakan pemeriksaan hak akses yang sama ketika mengakses alur support.

Sumber: `app/Http/Controllers/SupportController.php:1280`

```php
private function authorizeSupport(): void
{
    abort_unless(in_array(auth()->user()?->role, ['support', 'manager'], true), 403);
}

private function authorizeManager(): void
{
    abort_unless(auth()->user()?->role === 'manager', 403);
}

private function authorizeTicketHandler(Ticket $ticket): void
{
    $this->authorizeSupport();

    abort_unless(
        ($ticket->status === 'baru' && $ticket->assigned_to === null)
            || $ticket->assigned_to === auth()->id()
            || $this->canConfirmInternalTicket($ticket, auth()->user()),
        403,
    );
}
```

## K. Chat dan Notifikasi Realtime

### K.1. Menyimpan Chat Karyawan

Chat karyawan hanya aktif saat tiket berstatus `proses` dan hanya dapat dikirim kepada IT Support yang menangani tiket tersebut.

Sumber: `app/Http/Controllers/EmployeeController.php:241`

```php
public function storeMessage(Request $request): RedirectResponse
{
    $this->authorizeEmployee();

    $validated = $request->validate([
        'ticket_code' => ['required', 'exists:tickets,ticket_code'],
        'support_id' => ['required', 'exists:users,id'],
        'message' => ['required', 'string', 'max:1000'],
    ]);

    $ticket = Ticket::where('ticket_code', $validated['ticket_code'])->firstOrFail();
    $this->authorizeTicket($ticket);
    abort_unless($ticket->status === 'proses', 403);

    $support = User::where('role', 'support')->findOrFail($validated['support_id']);
    abort_unless($ticket->assigned_to === $support->id, 403);

    $message = TicketMessage::create([
        'ticket_id' => $ticket->id,
        'sender_id' => $request->user()->id,
        'receiver_id' => $support->id,
        'message' => $validated['message'],
    ]);

    $this->notifyChat($request->user(), $support, $ticket, $message->message);
    ChatMessageCreated::dispatch($message);

    return redirect()
        ->route('employee.chat', ['ticket' => $ticket->ticket_code, 'support_id' => $support->id]);
}
```

### K.2. Broadcast Chat

Event broadcast dikirim melalui private channel milik penerima. Payload membawa informasi tiket dan isi pesan agar antarmuka dapat menampilkan chat baru tanpa reload halaman.

Sumber: `app/Events/ChatMessageCreated.php`

```php
class ChatMessageCreated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public TicketMessage $message)
    {
        $this->message->loadMissing(['sender', 'ticket']);
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('users.'.$this->message->receiver_id.'.chat');
    }

    public function broadcastAs(): string
    {
        return 'chat.message.created';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'mode' => $this->message->ticket_id ? 'ticket' : 'support',
            'ticket_code' => $this->message->ticket?->ticket_code,
            'sender_id' => $this->message->sender_id,
            'sender_name' => $this->message->sender?->name,
            'receiver_id' => $this->message->receiver_id,
            'message' => $this->message->message,
            'time' => $this->message->created_at?->format('H:i'),
        ];
    }
}
```

### K.3. Otorisasi Private Channel

Sumber: `routes/channels.php`

```php
Broadcast::channel('users.{id}.chat', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('users.{id}.notifications', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
```

### K.4. Listener Realtime pada Browser

Sumber: `resources/js/app.js`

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

## L. Pemakaian Sparepart pada Tiket

Ketika IT Support menyelesaikan pekerjaan, stok sparepart dikurangi. Sistem menyimpan jumlah stok sebelum dan sesudah penggunaan agar jejak perubahan dapat diaudit.

Sumber: `app/Http/Controllers/SupportController.php:2264`

```php
private function consumeTicketSpareparts(Ticket $ticket, array $spareparts): void
{
    foreach ($spareparts as $sparepartId => $quantity) {
        $quantity = (int) $quantity;
        if ($quantity < 1) {
            continue;
        }

        $sparepart = Sparepart::find($sparepartId);
        if (! $sparepart) {
            continue;
        }

        $quantity = min($quantity, $sparepart->stock);
        if ($quantity < 1) {
            continue;
        }

        $stockBefore = $sparepart->stock;
        $sparepart->update(['stock' => $stockBefore - $quantity]);

        TicketSparepartUsage::create([
            'ticket_id' => $ticket->id,
            'sparepart_id' => $sparepart->id,
            'user_id' => auth()->id(),
            'sparepart_name' => $sparepart->name,
            'unit' => $sparepart->unit,
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $sparepart->stock,
        ]);
    }
}
```

## M. Pencatatan Maintenance Perangkat

Pencatatan maintenance menghubungkan perangkat, petugas, kondisi perangkat, serta sparepart yang digunakan. Setelah maintenance tersimpan, data kondisi inventaris ikut diperbarui.

Sumber: `app/Http/Controllers/SupportController.php:290`

```php
public function storeMaintenance(Request $request): RedirectResponse
{
    $this->authorizeSupport();

    $validated = $request->validate([
        'device_inventory_id' => ['nullable', 'exists:device_inventories,id'],
        'maintenance_date' => ['nullable', 'date'],
        'hotel' => ['required', 'string', 'max:255'],
        'department' => ['nullable', 'string', 'max:255'],
        'staff' => ['nullable', 'string', 'max:255'],
        'device_type' => ['nullable', 'string', 'max:255'],
        'status' => ['required', Rule::in(DeviceInventory::STATUSES)],
        'spareparts' => ['nullable', 'array'],
        'spareparts.*' => ['nullable', 'integer', 'min:0'],
    ]);

    $record = MaintenanceRecord::create([
        ...collect($validated)->except('spareparts')->all(),
        'maintenance_date' => $validated['maintenance_date'] ?? today(),
        'user_id' => $request->user()->id,
    ]);

    if (! empty($validated['device_inventory_id'])) {
        DeviceInventory::whereKey($validated['device_inventory_id'])->update([
            'status' => $validated['status'],
        ]);
    }

    foreach (($validated['spareparts'] ?? []) as $sparepartId => $quantity) {
        $sparepart = Sparepart::find($sparepartId);
        if (! $sparepart || (int) $quantity < 1) {
            continue;
        }

        $record->spareparts()->attach($sparepart->id, ['quantity' => (int) $quantity]);
        $sparepart->update(['stock' => max(0, $sparepart->stock - (int) $quantity)]);
    }

    return redirect()
        ->route($this->routeName('maintenance'))
        ->with('status', 'Maintenance perangkat berhasil disimpan.');
}
```

## N. Report Harian dan Laporan Manajemen Bulanan

### N.1. Menyimpan Report Harian

Sumber: `app/Http/Controllers/SupportController.php:394`

```php
public function storeReport(Request $request): RedirectResponse
{
    $this->authorizeSupport();

    DailyReport::create($this->reportPayload($request) + [
        'user_id' => $request->user()->id,
    ]);

    return redirect()
        ->route($this->routeName('reports'))
        ->with('status', 'Report harian berhasil dibuat.');
}

private function reportPayload(Request $request, ?DailyReport $report = null): array
{
    $validated = $request->validate([
        'hotel' => ['required', 'string', 'max:255'],
        'work_date' => ['required', 'date'],
        'status' => ['required', 'string', 'max:255'],
        'activity' => ['required', 'string', 'max:255', Rule::exists('report_activities', 'name')],
        'description' => ['nullable', 'string'],
    ]);

    $timeSource = $report?->recorded_at ?? $report?->created_at ?? now();
    $validated['recorded_at'] = Carbon::parse($validated['work_date'])->setTimeFrom($timeSource);
    $validated['department'] = $request->user()?->department ?: 'IT Support';

    return $validated;
}
```

### N.2. Ekspor Laporan Manajemen Bulanan

IT Manager dapat memilih hotel, bulan, dan tahun. Sistem menyusun workbook Excel berisi tiga sheet: report kerja, inventaris PC/laptop, dan inventaris Wi-Fi.

Sumber: `app/Http/Controllers/SupportController.php:518`

```php
public function exportMonthlyManagement(Request $request): Response
{
    $this->authorizeSupport();

    $validated = $request->validate([
        'hotel' => ['required', 'string', Rule::in($this->hotels())],
        'month' => ['required', 'integer', 'between:1,12'],
        'year' => ['required', 'integer', 'between:2020,2100'],
    ]);

    $period = Carbon::create((int) $validated['year'], (int) $validated['month'], 1);
    $hotel = $validated['hotel'];
    $xlsx = $this->monthlyManagementWorkbookXlsx($hotel, $period);
    $fileName = Str::slug($hotel.' monthly report '.$this->monthNames()[(int) $validated['month']].' '.$validated['year']).'.xlsx';

    return response($xlsx, 200, [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        'Cache-Control' => 'max-age=0',
    ]);
}
```

## O. Pengelolaan Akun oleh IT Manager

IT Manager hanya dapat membuat atau memperbarui akun dengan peran `employee` dan `support`. Profil IT Support secara otomatis menggunakan unit `Waringin Hospitality` dan departemen `IT Support`.

Sumber: `app/Http/Controllers/SupportController.php:2665`

```php
private function accountPayload(Request $request, ?User $user = null, bool $passwordRequired = false): array
{
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'department' => ['nullable', 'string', 'max:255'],
        'hotel_unit' => ['nullable', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
        'role' => ['required', Rule::in(['employee', 'support'])],
        'password' => [$passwordRequired ? 'required' : 'nullable', 'string', 'min:8'],
    ]);

    if ($validated['role'] === 'support') {
        $validated['hotel_unit'] = 'Waringin Hospitality';
        $validated['department'] = 'IT Support';
    } else {
        $request->validate([
            'hotel_unit' => ['required', 'string', 'max:255'],
        ]);
    }

    if (blank($validated['password'] ?? null)) {
        unset($validated['password']);
    } else {
        $validated['password'] = Hash::make($validated['password']);
    }

    return $validated;
}
```

## P. Normalisasi Relasi Hotel

Trait `BelongsToHotel` digunakan oleh tiket, report, inventaris, sparepart, histori sparepart, maintenance, dan access point. Nilai nama hotel pada form disimpan sebagai relasi `hotel_id`.

Sumber: `app/Models/Concerns/BelongsToHotel.php`

```php
trait BelongsToHotel
{
    public function hotelRecord(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'hotel_id');
    }

    public function getHotelAttribute(): ?string
    {
        return $this->hotelRecord?->name;
    }

    public function setHotelAttribute(?string $value): void
    {
        $name = trim((string) $value);

        $this->attributes['hotel_id'] = $name === ''
            ? null
            : Hotel::query()->firstOrCreate(['name' => $name], ['is_active' => true])->id;

        $this->unsetRelation('hotelRecord');
    }

    public function scopeWhereHotelName(Builder $query, string $value, string $operator = '='): Builder
    {
        return $query->whereHas('hotelRecord',
            fn (Builder $hotelQuery) => $hotelQuery->where('name', $operator, $value));
    }
}
```

## Q. Struktur Database Utama

### Q.1. Tabel Tiket, Notifikasi, dan Chat

Sumber: `database/migrations/2026_05_27_000002_create_helpdesk_ticket_tables.php`

```php
Schema::create('tickets', function (Blueprint $table) {
    $table->id();
    $table->string('ticket_code')->unique();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
    $table->string('report');
    $table->string('department')->nullable();
    $table->text('description');
    $table->enum('status', ['baru', 'proses', 'konfirmasi', 'selesai', 'batal', 'dikembalikan'])
        ->default('baru');
    $table->boolean('is_pinned')->default(false);
    $table->timestamp('reported_at')->nullable();
    $table->timestamp('resolved_at')->nullable();
    $table->timestamp('confirmed_at')->nullable();
    $table->timestamps();
});

Schema::create('helpdesk_notifications', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('ticket_id')->nullable()->constrained()->cascadeOnDelete();
    $table->string('type')->default('ticket');
    $table->string('title');
    $table->text('body');
    $table->timestamp('read_at')->nullable();
    $table->timestamps();
});

Schema::create('ticket_messages', function (Blueprint $table) {
    $table->id();
    $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
    $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('receiver_id')->nullable()->constrained('users')->nullOnDelete();
    $table->text('message');
    $table->timestamps();
});
```

### Q.2. Tabel Profil Berdasarkan Peran

Sumber: `database/migrations/2026_05_31_000015_create_role_profile_tables.php`

```php
private function createProfileTable(string $tableName): void
{
    Schema::create($tableName, function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
        $table->string('name');
        $table->string('department')->nullable();
        $table->string('hotel_unit')->nullable();
        $table->string('profile_photo_path')->nullable();
        $table->timestamps();
    });
}
```

Tiga tabel profil yang dibuat:

```php
$this->createProfileTable('it_managers');
$this->createProfileTable('it_supports');
$this->createProfileTable('employees');
```

### Q.3. Tabel Penggunaan Sparepart pada Tiket

Sumber: `database/migrations/2026_05_31_000017_replace_hotel_names_with_foreign_keys_and_track_ticket_spareparts.php`

```php
Schema::create('ticket_sparepart_usages', function (Blueprint $table) {
    $table->id();
    $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
    $table->foreignId('sparepart_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
    $table->string('sparepart_name');
    $table->string('unit')->nullable();
    $table->unsignedInteger('quantity');
    $table->unsignedInteger('stock_before');
    $table->unsignedInteger('stock_after');
    $table->timestamps();
});
```

## R. Daftar File Sumber Lengkap

Apabila lampiran digital diperbolehkan, file berikut dapat ikut disertakan sebagai kode sumber lengkap:

| Kelompok | File |
| --- | --- |
| Route dan dashboard | `routes/web.php` |
| Autentikasi | `app/Http/Controllers/AuthController.php` |
| Alur karyawan | `app/Http/Controllers/EmployeeController.php` |
| Alur IT Support dan IT Manager | `app/Http/Controllers/SupportController.php` |
| Model pengguna | `app/Models/User.php` |
| Model tiket | `app/Models/Ticket.php` |
| Model chat | `app/Models/TicketMessage.php` |
| Model notifikasi | `app/Models/HelpdeskNotification.php` |
| Model hotel | `app/Models/Hotel.php` |
| Trait relasi hotel | `app/Models/Concerns/BelongsToHotel.php` |
| Event realtime chat | `app/Events/ChatMessageCreated.php` |
| Event realtime notifikasi | `app/Events/HelpdeskNotificationCreated.php` |
| Channel realtime | `routes/channels.php` |
| Listener realtime browser | `resources/js/app.js` |
| Migrasi database | `database/migrations/` |

## S. Saran Penempatan pada Skripsi

Untuk lampiran cetak, bagian yang paling penting adalah:

1. Pembagian route berdasarkan peran.
2. Model tiket dan status penanganan.
3. Alur karyawan membuat serta mengonfirmasi tiket.
4. Alur IT Manager melakukan plotting.
5. Alur IT Support menangani tiket.
6. Chat dan notifikasi realtime.
7. Pemakaian sparepart dan maintenance.
8. Report harian serta ekspor laporan bulanan.
9. Pengelolaan akun oleh IT Manager.
10. Struktur database utama.

Bagian tabel pemetaan alur tetap disertakan agar pembaca dapat mengetahui bahwa fitur CRUD inventaris perangkat, sparepart, access point, hotel, dan akun pengguna juga telah tercakup dalam implementasi.

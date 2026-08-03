<?php

namespace Tests\Feature;

use App\Events\ChatMessageCreated;
use App\Events\HelpdeskNotificationCreated;
use App\Models\AccessPoint;
use App\Models\DailyReport;
use App\Models\DeviceInventory;
use App\Models\HelpdeskNotification;
use App\Models\Hotel;
use App\Models\Sparepart;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TicketSparepartUsage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_guest_is_redirected_to_login_flow(): void
    {
        $this->get('/')->assertRedirect(route('dashboard'));

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-password-toggle', false)
            ->assertSee('#icon-eye', false)
            ->assertSee('id="icon-eye-off"', false)
            ->assertDontSee('Ingat saya');
    }

    public function test_manager_can_login_and_view_manager_dashboard(): void
    {
        User::updateOrCreate(
            ['email' => 'manager-test@waringin.test'],
            [
                'name' => 'Manager Test',
                'role' => 'manager',
                'hotel_unit' => 'Jakarta Area',
                'department' => 'IT',
                'password' => Hash::make('password123'),
            ],
        );

        $this->post('/login', [
            'email' => 'manager-test@waringin.test',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Cluster IT Manager')
            ->assertSee('Kelola Akun');
    }

    public function test_dashboard_ticket_summary_can_be_filtered_by_hotel(): void
    {
        $manager = User::factory()->create([
            'role' => 'manager',
        ]);
        $hotelA = Hotel::create([
            'name' => 'Hotel Filter A',
            'is_active' => true,
        ]);
        $hotelB = Hotel::create([
            'name' => 'Hotel Filter B',
            'is_active' => true,
        ]);

        Ticket::create([
            'ticket_code' => 'T1',
            'user_id' => $manager->id,
            'report' => 'PC down',
            'department' => 'IT',
            'hotel' => $hotelA->name,
            'hotel_id' => $hotelA->id,
            'description' => 'PC tidak menyala.',
            'status' => 'baru',
            'reported_at' => now(),
        ]);
        Ticket::create([
            'ticket_code' => 'T2',
            'user_id' => $manager->id,
            'report' => 'Instalasi aplikasi',
            'department' => 'IT',
            'hotel' => $hotelA->name,
            'hotel_id' => $hotelA->id,
            'description' => 'Instal aplikasi standar.',
            'status' => 'selesai',
            'reported_at' => now(),
            'resolved_at' => now(),
        ]);
        Ticket::create([
            'ticket_code' => 'T3',
            'user_id' => $manager->id,
            'report' => 'Kendala aplikasi',
            'department' => 'IT',
            'hotel' => $hotelB->name,
            'hotel_id' => $hotelB->id,
            'description' => 'Aplikasi lambat.',
            'status' => 'proses',
            'reported_at' => now(),
        ]);

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Semua Hotel')
            ->assertSee($hotelA->name)
            ->assertSee($hotelB->name);

        $this->actingAs($manager)
            ->getJson(route('dashboard.ticket-summary', ['period' => 'month']))
            ->assertOk()
            ->assertJsonPath('stats.total', 3)
            ->assertJsonPath('stats.new', 1)
            ->assertJsonPath('stats.done', 1)
            ->assertJsonPath('stats.process', 1);

        $this->actingAs($manager)
            ->getJson(route('dashboard.ticket-summary', ['period' => 'month', 'hotel' => $hotelA->id]))
            ->assertOk()
            ->assertJsonPath('stats.total', 2)
            ->assertJsonPath('stats.new', 1)
            ->assertJsonPath('stats.done', 1)
            ->assertJsonPath('stats.process', 0);
    }

    public function test_manager_and_support_sidebar_items_follow_requested_order(): void
    {
        $manager = User::factory()->create([
            'role' => 'manager',
        ]);
        $support = User::factory()->create([
            'role' => 'support',
        ]);
        $managerSidebar = [
            route('dashboard'),
            route('manager.tickets.index'),
            route('manager.reports'),
            route('manager.maintenance'),
            route('manager.devices'),
            route('manager.spareparts'),
            route('manager.access-points'),
            route('manager.hotels'),
            route('manager.accounts'),
            route('manager.chat'),
        ];
        $supportSidebar = [
            route('dashboard'),
            route('support.tickets.index'),
            route('support.reports'),
            route('support.maintenance'),
            route('support.devices'),
            route('support.spareparts'),
            route('support.access-points'),
            route('support.chat'),
        ];

        $this->actingAs($manager)
            ->get(route('manager.tickets.index'))
            ->assertOk()
            ->assertSeeInOrder($managerSidebar, false);

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder($managerSidebar, false);

        $this->actingAs($support)
            ->get(route('support.tickets.index'))
            ->assertOk()
            ->assertSeeInOrder($supportSidebar, false);

        $this->actingAs($support)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder($supportSidebar, false);
    }

    public function test_employee_can_access_ticket_feature_pages(): void
    {
        $employee = User::factory()->create([
            'name' => 'Rina Karyawan',
            'email' => 'rina-feature@waringin.test',
            'role' => 'employee',
            'hotel_unit' => 'Hotel 88 Mangga Besar',
            'department' => 'Front Office',
        ]);
        $support = User::factory()->create([
            'name' => 'Bima IT Support',
            'email' => 'bima-feature@waringin.test',
            'role' => 'support',
            'hotel_unit' => 'Waringin Hospitality',
            'department' => 'IT Support',
        ]);
        $ticket = Ticket::create([
            'ticket_code' => 'T1',
            'user_id' => $employee->id,
            'assigned_to' => $support->id,
            'report' => 'PC Rusak',
            'department' => 'Front Office',
            'hotel' => 'Hotel 88 Mangga Besar',
            'description' => 'PC saya rusak dan tidak bisa membuka aplikasi operasional.',
            'status' => 'konfirmasi',
            'reported_at' => now(),
        ]);
        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'sender_id' => $support->id,
            'receiver_id' => $employee->id,
            'message' => 'Sebentar saya proses',
        ]);

        $this->actingAs($employee)
            ->get('/dashboard?period=week')
            ->assertOk()
            ->assertSee('Per Minggu')
            ->assertSee('Total Tiket Minggu Ini')
            ->assertSee('Karyawan Unit Hotel')
            ->assertDontSee('New Auto-Response')
            ->assertDontSee('Export Report');

        $this->actingAs($employee)
            ->get(route('employee.tickets.index'))
            ->assertOk()
            ->assertSee('Buat Tiket')
            ->assertSee('#T1')
            ->assertSee(route('employee.tickets.show', 'T1'), false)
            ->assertSee(route('employee.tickets.action', 'T1'), false);

        $this->actingAs($employee)->get(route('employee.tickets.create'))->assertOk()->assertSee('Buat Tiket')->assertSee('Kembali');
        $this->actingAs($employee)->get(route('employee.tickets.show', 'T1'))->assertOk()->assertSee('Detail Tiket');
        $this->actingAs($employee)->get(route('employee.tickets.action', 'T1'))->assertOk()->assertSee('Konfirmasi')->assertSee('Ingin Membatalkan Tiket #T1');
        $this->actingAs($employee)->get(route('employee.chat'))->assertOk()->assertSee('Chat aktif hanya untuk tiket proses');
        $this->actingAs($employee)->get(route('employee.profile'))->assertOk()->assertSee('Ganti Foto Profil')->assertSee('Ingin Menyimpan Perubahan?');
        $this->actingAs($employee)->get(route('employee.guide'))->assertOk()->assertSee('Cara Membuat Tiket')->assertSee('Buka menu Tiket');
    }

    public function test_ticket_creation_forms_show_identity_fields_above_compact_issue_fields_for_all_roles(): void
    {
        foreach (['employee', 'support', 'manager'] as $role) {
            $user = User::factory()->create([
                'name' => ucfirst($role).' Nanda',
                'role' => $role,
                'hotel_unit' => 'Hotel 88 Kedungsari',
                'department' => $role === 'employee' ? 'Front Office' : 'IT Support',
            ]);
            $prefix = $role === 'employee' ? 'employee' : $role;

            $this->actingAs($user)
                ->get(route($prefix.'.tickets.create'))
                ->assertOk()
                ->assertSee('ticket-create-info', false)
                ->assertSee('ticket-create-issue', false)
                ->assertSeeInOrder([
                    'name="hotel"',
                    'name="creator"',
                    'name="department"',
                    'name="reported_at"',
                    'name="report"',
                    'name="description"',
                ], false);
        }
    }

    public function test_employee_can_update_profile_in_database(): void
    {
        Storage::fake('public');

        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'Front Office',
            'hotel_unit' => 'Hotel 88 Mangga Besar',
        ]);

        $this->actingAs($employee)
            ->patch(route('employee.profile.update'), [
                'name' => 'Rina Updated',
                'email' => 'rina-updated@waringin.test',
                'department' => 'Finance',
                'hotel_unit' => 'Luminor Pecenongan',
                'password' => '',
                'profile_photo' => UploadedFile::fake()->createWithContent(
                    'profile.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=')
                ),
            ])
            ->assertRedirect(route('employee.profile'))
            ->assertSessionHas('profile_photo_updated', true);

        $employee->refresh();

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'email' => 'rina-updated@waringin.test',
        ]);
        $this->assertDatabaseHas('employees', [
            'user_id' => $employee->id,
            'name' => 'Rina Updated',
            'department' => 'Finance',
            'hotel_id' => Hotel::where('name', 'Luminor Pecenongan')->value('id'),
        ]);
        $this->assertNotNull($employee->profile_photo_path);
        Storage::disk('public')->assertExists($employee->profile_photo_path);
        $this->assertStringContainsString('/storage/'.$employee->profile_photo_path, $employee->profile_photo_url);
    }

    public function test_role_profiles_are_stored_in_separate_tables_with_user_foreign_keys(): void
    {
        $manager = User::factory()->create([
            'name' => 'Manager Terpisah',
            'role' => 'manager',
        ]);
        $support = User::factory()->create([
            'name' => 'Support Terpisah',
            'role' => 'support',
        ]);
        $employee = User::factory()->create([
            'name' => 'Karyawan Terpisah',
            'role' => 'employee',
        ]);

        $this->assertFalse(Schema::hasColumn('users', 'name'));
        $this->assertFalse(Schema::hasColumn('users', 'department'));
        $this->assertFalse(Schema::hasColumn('users', 'hotel_unit'));
        $this->assertFalse(Schema::hasColumn('users', 'profile_photo_path'));
        $this->assertFalse(Schema::hasColumn('employees', 'hotel_unit'));
        $this->assertFalse(Schema::hasColumn('it_supports', 'hotel_unit'));
        $this->assertFalse(Schema::hasColumn('it_managers', 'hotel_unit'));
        $this->assertTrue(Schema::hasColumn('employees', 'hotel_id'));
        $this->assertTrue(Schema::hasColumn('it_supports', 'hotel_id'));
        $this->assertTrue(Schema::hasColumn('it_managers', 'hotel_id'));
        $this->assertDatabaseHas('it_managers', ['user_id' => $manager->id, 'name' => 'Manager Terpisah']);
        $this->assertDatabaseHas('it_supports', ['user_id' => $support->id, 'name' => 'Support Terpisah']);
        $this->assertDatabaseHas('employees', ['user_id' => $employee->id, 'name' => 'Karyawan Terpisah']);

        $employee->delete();

        $this->assertSoftDeleted('users', ['id' => $employee->id]);
        $this->assertDatabaseHas('employees', ['user_id' => $employee->id, 'name' => 'Karyawan Terpisah']);
        $this->assertNull(User::find($employee->id));
        $this->assertNotNull(User::withTrashed()->find($employee->id));
    }

    public function test_deleted_helpdesk_records_are_hidden_in_web_queries_but_kept_in_database(): void
    {
        $user = User::factory()->create([
            'role' => 'employee',
            'hotel_unit' => 'Hotel 88 Kedungsari',
        ]);
        $hotel = Hotel::firstOrCreate(['name' => 'Hotel 88 Kedungsari'], ['is_active' => true]);
        $ticket = Ticket::create([
            'ticket_code' => 'T-SOFT',
            'user_id' => $user->id,
            'report' => 'Printer Rusak',
            'department' => 'Front Office',
            'hotel' => $hotel->name,
            'description' => 'Printer tidak bisa mencetak.',
            'status' => 'baru',
            'reported_at' => now(),
        ]);
        $report = DailyReport::create([
            'user_id' => $user->id,
            'work_date' => now()->toDateString(),
            'activity' => 'Cek printer',
            'hotel' => $hotel->name,
            'department' => 'IT Support',
            'status' => 'Selesai',
            'description' => 'Pengecekan printer front office.',
        ]);
        $device = DeviceInventory::create([
            'hotel' => $hotel->name,
            'department' => 'Front Office',
            'staff' => 'Rina',
            'type' => 'Komputer',
            'status' => 'Aktif',
        ]);
        $sparepart = Sparepart::create([
            'hotel' => $hotel->name,
            'name' => 'Mouse',
            'type' => 'Peripheral',
            'stock' => 5,
            'unit' => 'pcs',
        ]);
        $accessPoint = AccessPoint::create([
            'hotel' => $hotel->name,
            'name' => 'Lobby',
            'status' => 'Online',
        ]);

        foreach ([$ticket, $report, $device, $sparepart, $accessPoint, $hotel] as $record) {
            $record->delete();
        }

        $this->assertSoftDeleted('tickets', ['id' => $ticket->id]);
        $this->assertSoftDeleted('daily_reports', ['id' => $report->id]);
        $this->assertSoftDeleted('device_inventories', ['id' => $device->id]);
        $this->assertSoftDeleted('spareparts', ['id' => $sparepart->id]);
        $this->assertSoftDeleted('access_points', ['id' => $accessPoint->id]);
        $this->assertSoftDeleted('hotels', ['id' => $hotel->id]);

        $this->assertNull(Ticket::find($ticket->id));
        $this->assertNull(DailyReport::find($report->id));
        $this->assertNull(DeviceInventory::find($device->id));
        $this->assertNull(Sparepart::find($sparepart->id));
        $this->assertNull(AccessPoint::find($accessPoint->id));
        $this->assertNull(Hotel::find($hotel->id));

        $this->assertNotNull(Ticket::withTrashed()->find($ticket->id));
        $this->assertNotNull(DailyReport::withTrashed()->find($report->id));
        $this->assertNotNull(DeviceInventory::withTrashed()->find($device->id));
        $this->assertNotNull(Sparepart::withTrashed()->find($sparepart->id));
        $this->assertNotNull(AccessPoint::withTrashed()->find($accessPoint->id));
        $this->assertNotNull(Hotel::withTrashed()->find($hotel->id));
    }

    public function test_ticket_history_keeps_deleted_reporter_and_assignee_names(): void
    {
        $employee = User::factory()->create([
            'name' => 'Rina Riwayat',
            'role' => 'employee',
        ]);
        $support = User::factory()->create([
            'name' => 'Bima Riwayat',
            'role' => 'support',
        ]);
        $ticket = Ticket::create([
            'ticket_code' => 'T-HISTORY',
            'user_id' => $employee->id,
            'assigned_to' => $support->id,
            'report' => 'Laptop Rusak',
            'department' => 'Front Office',
            'hotel' => 'Hotel 88 Kedungsari',
            'description' => 'Laptop tidak bisa menyala.',
            'status' => 'selesai',
            'reported_at' => now(),
        ]);

        $employee->delete();
        $support->delete();

        $this->assertNull(User::find($employee->id));
        $this->assertNull(User::find($support->id));

        $historicalTicket = Ticket::with(['reporter', 'assignee'])->findOrFail($ticket->id);

        $this->assertSame('Rina Riwayat', $historicalTicket->reporter?->name);
        $this->assertSame('Bima Riwayat', $historicalTicket->assignee?->name);
    }

    public function test_manager_account_update_moves_profile_when_role_changes(): void
    {
        $manager = User::factory()->create([
            'role' => 'manager',
        ]);
        $employee = User::factory()->create([
            'name' => 'Karyawan Berubah Role',
            'email' => 'ubah-role@waringin.test',
            'role' => 'employee',
            'hotel_unit' => 'Hotel 88 Kedungsari',
            'department' => 'Finance',
        ]);

        $this->actingAs($manager)
            ->put(route('manager.accounts.update', $employee), [
                'name' => 'Support Baru',
                'email' => 'ubah-role@waringin.test',
                'role' => 'support',
                'hotel_unit' => 'Hotel 88 Kedungsari',
                'department' => 'Finance',
                'password' => '',
            ])
            ->assertRedirect(route('manager.accounts.show', $employee));

        $employee->refresh();

        $this->assertSame('support', $employee->role);
        $this->assertSame('Support Baru', $employee->name);
        $this->assertSame('IT Support', $employee->department);
        $this->assertSame('Waringin Hospitality', $employee->hotel_unit);
        $this->assertDatabaseMissing('employees', ['user_id' => $employee->id]);
        $this->assertDatabaseHas('it_supports', [
            'user_id' => $employee->id,
            'name' => 'Support Baru',
            'department' => 'IT Support',
            'hotel_id' => null,
        ]);

        $this->actingAs($manager)
            ->get(route('manager.accounts', ['role' => 'support', 'search' => 'Support Baru']))
            ->assertOk()
            ->assertSee('Support Baru');
    }

    public function test_dashboard_filters_topbar_notifications_and_shows_unread_chat_dot(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
        ]);

        HelpdeskNotification::create([
            'user_id' => $employee->id,
            'type' => 'chat',
            'title' => 'Chat Baru',
            'body' => 'Pesan chat hari ini.',
        ]);
        HelpdeskNotification::create([
            'user_id' => $employee->id,
            'type' => 'ticket_processed',
            'title' => 'Tiket Diproses',
            'body' => 'Tiket hari ini mulai diproses.',
        ]);
        HelpdeskNotification::create([
            'user_id' => $employee->id,
            'type' => 'ticket',
            'title' => 'Notifikasi Lama',
            'body' => 'Notifikasi ini di luar periode dashboard.',
        ])->forceFill([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ])->save();

        $this->actingAs($employee)
            ->get('/dashboard?period=week')
            ->assertOk()
            ->assertSee('chat-unread-dot', false)
            ->assertSee('Tiket hari ini mulai diproses.')
            ->assertDontSee('Pesan chat hari ini.')
            ->assertDontSee('Notifikasi ini di luar periode dashboard.');
    }

    public function test_non_employee_cannot_access_employee_pages(): void
    {
        $manager = User::factory()->create([
            'role' => 'manager',
        ]);

        $this->actingAs($manager)
            ->get(route('employee.tickets.index'))
            ->assertForbidden();
    }

    public function test_ticket_changes_notify_other_related_users_and_dispatch_realtime_events(): void
    {
        Event::fake([HelpdeskNotificationCreated::class]);

        $employee = User::factory()->create([
            'name' => 'Pelapor Realtime',
            'role' => 'employee',
            'hotel_unit' => 'Hotel 88 Kedungsari',
            'department' => 'Front Office',
        ]);
        $support = User::factory()->create([
            'name' => 'Support Realtime',
            'role' => 'support',
        ]);
        $manager = User::factory()->create([
            'name' => 'Manager Realtime',
            'role' => 'manager',
        ]);

        $this->actingAs($employee)
            ->post(route('employee.tickets.store'), [
                'report' => 'Printer realtime rusak',
                'reported_at' => now()->format('Y-m-d'),
                'description' => 'Printer tidak dapat digunakan untuk mencetak.',
            ])
            ->assertRedirect(route('employee.tickets.index'));

        $ticket = Ticket::where('user_id', $employee->id)->firstOrFail();

        $this->assertDatabaseHas('helpdesk_notifications', [
            'user_id' => $support->id,
            'ticket_id' => $ticket->id,
            'type' => 'ticket_created',
        ]);
        $this->assertDatabaseHas('helpdesk_notifications', [
            'user_id' => $manager->id,
            'ticket_id' => $ticket->id,
            'type' => 'ticket_created',
        ]);

        $this->actingAs($support)
            ->patch(route('support.tickets.confirm', $ticket))
            ->assertRedirect(route('support.tickets.action', $ticket));

        $this->assertDatabaseHas('helpdesk_notifications', [
            'user_id' => $employee->id,
            'ticket_id' => $ticket->id,
            'type' => 'ticket_processed',
        ]);
        Event::assertDispatched(HelpdeskNotificationCreated::class);
    }

    public function test_device_management_status_column_uses_colored_pills_for_support_and_manager(): void
    {
        $support = User::factory()->create([
            'role' => 'support',
        ]);
        $manager = User::factory()->create([
            'role' => 'manager',
        ]);

        DeviceInventory::create([
            'hotel' => 'Hotel 88 Kedungsari',
            'device_type' => 'Laptop Aktif',
            'status' => 'Aktif',
        ]);
        DeviceInventory::create([
            'hotel' => 'Hotel 88 Kedungsari',
            'device_type' => 'Laptop Tidak Aktif',
            'status' => 'Tidak Aktif',
        ]);

        foreach ([[$support, 'support'], [$manager, 'manager']] as [$user, $prefix]) {
            $this->actingAs($user)
                ->get(route($prefix.'.devices'))
                ->assertOk()
                ->assertSee('device-status active', false)
                ->assertSee('device-status inactive', false);
        }
    }

    public function test_employee_ticket_filter_matches_support_panel_with_status_search(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
        ]);

        Ticket::create([
            'ticket_code' => 'T-FILTER-PROSES',
            'user_id' => $employee->id,
            'report' => 'Tiket tampil proses',
            'hotel' => 'Hotel 88 Kedungsari',
            'description' => 'Tiket ini harus muncul pada filter proses.',
            'status' => 'proses',
            'reported_at' => now(),
        ]);
        Ticket::create([
            'ticket_code' => 'T-FILTER-SELESAI',
            'user_id' => $employee->id,
            'report' => 'Tiket tidak tampil selesai',
            'hotel' => 'Hotel 88 Kedungsari',
            'description' => 'Tiket ini tidak boleh muncul pada filter proses.',
            'status' => 'selesai',
            'reported_at' => now(),
        ]);

        $this->actingAs($employee)
            ->get(route('employee.tickets.index', ['status' => 'proses']))
            ->assertOk()
            ->assertSee('Tiket tampil proses')
            ->assertDontSee('Tiket tidak tampil selesai')
            ->assertSee('placeholder="ID Tiket"', false)
            ->assertSee('placeholder="Nama Staff"', false)
            ->assertSee('placeholder="Hotel"', false)
            ->assertSee('placeholder="Department"', false)
            ->assertSee('placeholder="Laporan"', false)
            ->assertSee('name="status"', false)
            ->assertSee('employee-ticket-filter-panel', false);
    }

    public function test_ticket_pin_works_for_employee_support_and_manager(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
        ]);
        $support = User::factory()->create([
            'role' => 'support',
        ]);
        $manager = User::factory()->create([
            'role' => 'manager',
        ]);

        $oldTicket = Ticket::create([
            'ticket_code' => 'T1',
            'user_id' => $employee->id,
            'assigned_to' => $support->id,
            'report' => 'Tiket lama dipin',
            'hotel' => 'Hotel 88 Kedungsari',
            'description' => 'Tiket lama yang harus naik saat dipin.',
            'status' => 'selesai',
            'reported_at' => now()->subDay(),
        ]);
        Ticket::create([
            'ticket_code' => 'T2',
            'user_id' => $employee->id,
            'assigned_to' => $support->id,
            'report' => 'Tiket baru biasa',
            'hotel' => 'Hotel 88 Kedungsari',
            'description' => 'Tiket baru yang tidak dipin.',
            'status' => 'selesai',
            'reported_at' => now(),
        ]);
        $managerTicket = Ticket::create([
            'ticket_code' => 'T3',
            'user_id' => $manager->id,
            'report' => 'Tiket manager',
            'hotel' => 'Hotel 88 Kedungsari',
            'description' => 'Tiket yang dipin manager.',
            'status' => 'baru',
            'reported_at' => now()->subHours(2),
        ]);

        $this->actingAs($employee)
            ->from(route('employee.tickets.index', ['sort' => 'newest']))
            ->patch(route('employee.tickets.pin', $oldTicket))
            ->assertRedirect(route('employee.tickets.index', ['sort' => 'newest']));

        $this->assertTrue($oldTicket->fresh()->is_pinned);

        $this->actingAs($employee)
            ->get(route('employee.tickets.index', ['sort' => 'newest']))
            ->assertOk()
            ->assertSeeInOrder(['Tiket lama dipin', 'Tiket baru biasa']);

        $this->actingAs($support)
            ->patch(route('support.tickets.pin', $oldTicket))
            ->assertRedirect();

        $this->assertFalse($oldTicket->fresh()->is_pinned);

        $this->actingAs($manager)
            ->patch(route('manager.tickets.pin', $managerTicket))
            ->assertRedirect();

        $this->assertTrue($managerTicket->fresh()->is_pinned);
    }

    public function test_access_point_sorting_works_for_support_and_manager(): void
    {
        $support = User::factory()->create([
            'role' => 'support',
        ]);
        $manager = User::factory()->create([
            'role' => 'manager',
        ]);

        $oldest = AccessPoint::create([
            'hotel' => 'Hotel 88 Kedungsari',
            'name' => 'AP Alpha',
            'status' => 'Online',
        ]);
        $oldest->forceFill(['created_at' => now()->subDay(), 'updated_at' => now()->subDay()])->save();
        AccessPoint::create([
            'hotel' => 'Hotel 88 Kedungsari',
            'name' => 'AP Zulu',
            'status' => 'Online',
        ]);

        foreach ([[$support, 'support'], [$manager, 'manager']] as [$user, $prefix]) {
            $this->actingAs($user)
                ->get(route($prefix.'.access-points', ['sort' => 'newest']))
                ->assertOk()
                ->assertSeeInOrder(['AP Zulu', 'AP Alpha'])
                ->assertSee('value="oldest"', false)
                ->assertDontSee('value="name_desc"', false);

            $this->actingAs($user)
                ->get(route($prefix.'.access-points', ['sort' => 'oldest']))
                ->assertOk()
                ->assertSeeInOrder(['AP Alpha', 'AP Zulu']);
        }
    }

    public function test_manager_ticket_is_visible_to_support_and_only_the_handler_can_take_action(): void
    {
        $manager = User::factory()->create([
            'name' => 'Manager Pembuat Tiket',
            'role' => 'manager',
        ]);
        $handler = User::factory()->create([
            'name' => 'Support Handler',
            'role' => 'support',
        ]);
        $otherSupport = User::factory()->create([
            'name' => 'Support Lain',
            'role' => 'support',
        ]);
        $sparepart = Sparepart::create([
            'hotel' => 'Hotel 88 Kedungsari',
            'name' => 'Kabel LAN',
            'type' => 'Network',
            'stock' => 5,
            'unit' => 'pcs',
        ]);

        $this->actingAs($manager)
            ->post(route('manager.tickets.store'), [
                'report' => 'Router kantor bermasalah',
                'hotel' => 'Hotel 88 Kedungsari',
                'department' => 'IT',
                'reported_at' => now()->format('Y-m-d'),
                'description' => 'Router tidak dapat menghubungkan perangkat ke jaringan.',
            ])
            ->assertRedirect();

        $ticket = Ticket::where('user_id', $manager->id)->firstOrFail();

        $this->assertNull($ticket->assigned_to);
        $this->assertSame('baru', $ticket->status);

        $this->actingAs($handler)
            ->get(route('support.tickets.index'))
            ->assertOk()
            ->assertSee('#'.$ticket->ticket_code);

        $this->actingAs($handler)
            ->get(route('support.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Belum ditugaskan')
            ->assertSee('Chat aktif setelah tiket diproses');

        $this->actingAs($handler)
            ->get(route('support.tickets.action', $ticket))
            ->assertOk()
            ->assertSee('Chat aktif setelah tiket diproses')
            ->assertSee('Proses');

        $this->actingAs($handler)
            ->patch(route('support.tickets.cancel', $ticket))
            ->assertForbidden();

        $this->actingAs($handler)
            ->patch(route('support.tickets.confirm', $ticket))
            ->assertRedirect(route('support.tickets.action', $ticket));

        $ticket->refresh();
        $this->assertSame($handler->id, $ticket->assigned_to);
        $this->assertSame('proses', $ticket->status);

        $this->actingAs($handler)->get(route('support.tickets.action', $ticket))->assertOk();
        $this->actingAs($otherSupport)->get(route('support.tickets.action', $ticket))->assertForbidden();
        $this->actingAs($manager)->get(route('manager.tickets.action', $ticket))->assertForbidden();

        $this->actingAs($handler)
            ->patch(route('support.tickets.confirm', $ticket), [
                'action_note' => 'Router sudah kembali normal.',
                'spareparts' => [$sparepart->id => 2],
            ])
            ->assertRedirect(route('support.tickets.action', $ticket));

        $ticket->refresh();
        $this->assertSame('konfirmasi', $ticket->status);
        $this->assertDatabaseHas('helpdesk_notifications', [
            'user_id' => $manager->id,
            'ticket_id' => $ticket->id,
            'type' => 'ticket_confirmation',
        ]);
        $this->assertDatabaseHas('ticket_sparepart_usages', [
            'ticket_id' => $ticket->id,
            'sparepart_id' => $sparepart->id,
            'user_id' => $handler->id,
            'quantity' => 2,
            'stock_before' => 5,
            'stock_after' => 3,
        ]);
        $this->assertSame(3, $sparepart->refresh()->stock);
        $this->assertInstanceOf(TicketSparepartUsage::class, $ticket->sparepartUsages()->first());

        $this->actingAs($manager)
            ->get(route('manager.tickets.action', $ticket))
            ->assertOk()
            ->assertSee('Konfirmasi Selesai');

        $this->actingAs($manager)
            ->patch(route('manager.tickets.confirm', $ticket))
            ->assertRedirect(route('manager.tickets.action', $ticket));

        $ticket->refresh();
        $this->assertSame('selesai', $ticket->status);
        $this->assertNotNull($ticket->confirmed_at);
    }

    public function test_support_can_chat_with_internal_it_contacts_without_ticket_and_with_realtime_notification(): void
    {
        Event::fake([ChatMessageCreated::class, HelpdeskNotificationCreated::class]);

        $support = User::factory()->create([
            'name' => 'Support Pengirim',
            'role' => 'support',
        ]);
        $otherSupport = User::factory()->create([
            'name' => 'Support Penerima',
            'role' => 'support',
        ]);
        $manager = User::factory()->create([
            'name' => 'Manager Penerima',
            'role' => 'manager',
        ]);

        $this->actingAs($support)
            ->get(route('support.chat', ['mode' => 'support']))
            ->assertOk()
            ->assertSee('Internal IT')
            ->assertSee('Support Penerima')
            ->assertSee('Manager Penerima')
            ->assertDontSee('Tanpa tiket');

        $this->actingAs($support)
            ->post(route('support.chat.store'), [
                'contact_type' => 'support',
                'contact_id' => $otherSupport->id,
                'message' => 'Tolong cek jaringan lantai dua.',
            ])
            ->assertRedirect(route('support.chat', ['mode' => 'support', 'contact_id' => $otherSupport->id]))
            ->assertSessionMissing('status');

        $this->actingAs($support)
            ->post(route('support.chat.store'), [
                'contact_type' => 'support',
                'contact_id' => $manager->id,
                'message' => 'Mohon info prioritas tiket hari ini.',
            ])
            ->assertRedirect(route('support.chat', ['mode' => 'support', 'contact_id' => $manager->id]));

        $this->assertDatabaseHas('ticket_messages', [
            'ticket_id' => null,
            'sender_id' => $support->id,
            'receiver_id' => $otherSupport->id,
        ]);
        $this->assertDatabaseHas('ticket_messages', [
            'ticket_id' => null,
            'sender_id' => $support->id,
            'receiver_id' => $manager->id,
        ]);
        $this->assertDatabaseCount('helpdesk_notifications', 2);
        $this->assertDatabaseHas('helpdesk_notifications', [
            'user_id' => $otherSupport->id,
            'ticket_id' => null,
            'type' => 'chat',
        ]);
        $this->assertDatabaseHas('helpdesk_notifications', [
            'user_id' => $manager->id,
            'ticket_id' => null,
            'type' => 'chat',
        ]);
        Event::assertDispatched(ChatMessageCreated::class, 2);
        Event::assertDispatched(HelpdeskNotificationCreated::class, 2);

        $this->actingAs($support)
            ->get(route('support.chat', ['mode' => 'support', 'contact_id' => $manager->id]))
            ->assertOk()
            ->assertSee(now()->format('d - m - Y'));
    }

    public function test_manager_ticket_chat_opens_the_reporter_and_completed_ticket_is_read_only(): void
    {
        $manager = User::factory()->create([
            'role' => 'manager',
        ]);
        $employee = User::factory()->create([
            'name' => 'Karyawan Pelapor',
            'role' => 'employee',
        ]);
        $ticket = Ticket::create([
            'ticket_code' => 'T77',
            'user_id' => $employee->id,
            'assigned_to' => $manager->id,
            'report' => 'Printer kasir macet',
            'hotel' => 'Hotel 88 Kedungsari',
            'department' => 'Front Office',
            'description' => 'Printer tidak dapat mencetak.',
            'status' => 'selesai',
            'reported_at' => now(),
        ]);

        $this->actingAs($manager)
            ->get(route('manager.tickets.show', $ticket))
            ->assertOk()
            ->assertSee(route('manager.chat', [
                'mode' => 'employee',
                'ticket' => $ticket->ticket_code,
                'employee_id' => $employee->id,
            ]));

        $this->actingAs($manager)
            ->get(route('manager.chat', [
                'mode' => 'employee',
                'ticket' => $ticket->ticket_code,
                'employee_id' => $employee->id,
            ]))
            ->assertOk()
            ->assertSee('Riwayat chat hanya dapat dilihat')
            ->assertSee('#T77 - Printer kasir macet')
            ->assertSee('chat-ticket-complete', false)
            ->assertSee('disabled', false);

        $this->actingAs($manager)
            ->post(route('manager.chat.store'), [
                'contact_type' => 'employee',
                'ticket' => $ticket->ticket_code,
                'employee_id' => $employee->id,
                'message' => 'Pesan ini tidak boleh terkirim.',
            ])
            ->assertForbidden();
    }

    public function test_manager_account_management_displays_existing_photo_without_photo_upload_field(): void
    {
        $manager = User::factory()->create([
            'role' => 'manager',
        ]);

        $this->actingAs($manager)
            ->post(route('manager.accounts.store'), [
                'name' => 'Karyawan Dengan Foto',
                'email' => 'foto-akun@waringin.test',
                'role' => 'employee',
                'hotel_unit' => 'Hotel 88 Kedungsari',
                'department' => 'Finance',
                'password' => 'password123',
            ])
            ->assertRedirect(route('manager.accounts'));

        $account = User::where('email', 'foto-akun@waringin.test')->firstOrFail();
        $account->update(['profile_photo_path' => 'profile-photos/account-profile.png']);

        $this->actingAs($manager)
            ->get(route('manager.accounts'))
            ->assertOk()
            ->assertSee($account->profile_photo_url, false)
            ->assertSee('mini-avatar account-avatar', false);

        $this->actingAs($manager)
            ->get(route('manager.accounts.edit', $account))
            ->assertOk()
            ->assertDontSee('name="profile_photo"', false);
    }

    public function test_internal_ticket_creator_can_process_and_confirm_own_ticket_without_self_notification_or_chat(): void
    {
        foreach (['manager', 'support'] as $role) {
            $creator = User::factory()->create([
                'name' => ucfirst($role).' Pembuat Tiket',
                'role' => $role,
            ]);
            $prefix = $role === 'manager' ? 'manager' : 'support';

            $this->actingAs($creator)
                ->post(route($prefix.'.tickets.store'), [
                    'report' => 'Perangkat IT internal bermasalah',
                    'hotel' => 'Hotel 88 Kedungsari',
                    'department' => 'IT',
                    'reported_at' => now()->format('Y-m-d'),
                    'description' => 'Perangkat internal tidak dapat digunakan.',
                ])
                ->assertRedirect();

            $ticket = Ticket::where('user_id', $creator->id)->firstOrFail();

            $this->actingAs($creator)
                ->patch(route($prefix.'.tickets.confirm', $ticket))
                ->assertRedirect(route($prefix.'.tickets.action', $ticket));

            $ticket->refresh();
            $this->assertSame('proses', $ticket->status);
            $this->assertSame($creator->id, $ticket->assigned_to);

            $this->actingAs($creator)
                ->get(route($prefix.'.tickets.action', $ticket))
                ->assertOk()
                ->assertSee('Chat tidak tersedia untuk tiket yang dibuat sendiri')
                ->assertDontSee(route($prefix.'.chat', [
                    ...($role === 'manager' ? ['mode' => 'employee'] : []),
                    'ticket' => $ticket->ticket_code,
                    'employee_id' => $creator->id,
                ]), false);

            $this->actingAs($creator)
                ->patch(route($prefix.'.tickets.confirm', $ticket), [
                    'action_note' => 'Perangkat internal sudah kembali normal.',
                ])
                ->assertRedirect(route($prefix.'.tickets.action', $ticket));

            $ticket->refresh();
            $this->assertSame('konfirmasi', $ticket->status);
            $this->assertDatabaseMissing('helpdesk_notifications', [
                'user_id' => $creator->id,
                'ticket_id' => $ticket->id,
            ]);

            $this->actingAs($creator)
                ->get(route($prefix.'.tickets.action', $ticket))
                ->assertOk()
                ->assertSee('Konfirmasi Selesai');

            $this->actingAs($creator)
                ->patch(route($prefix.'.tickets.confirm', $ticket))
                ->assertRedirect(route($prefix.'.tickets.action', $ticket));

            $ticket->refresh();
            $this->assertSame('selesai', $ticket->status);
            $this->assertNotNull($ticket->confirmed_at);
        }
    }

    public function test_completed_ticket_chat_button_is_disabled_for_a_support_user_who_did_not_handle_it(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
        ]);
        $handler = User::factory()->create([
            'role' => 'support',
        ]);
        $otherSupport = User::factory()->create([
            'role' => 'support',
        ]);
        $ticket = Ticket::create([
            'ticket_code' => 'T88',
            'user_id' => $employee->id,
            'assigned_to' => $handler->id,
            'report' => 'Monitor kasir mati',
            'hotel' => 'Hotel 88 Kedungsari',
            'department' => 'Front Office',
            'description' => 'Monitor tidak menampilkan gambar.',
            'status' => 'selesai',
            'reported_at' => now(),
        ]);

        $this->actingAs($otherSupport)
            ->get(route('support.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('detail-chat-btn disabled', false)
            ->assertSee('Riwayat chat hanya tersedia untuk petugas yang menangani tiket');
    }

    public function test_unused_columns_are_removed_and_device_statuses_are_limited_to_active_values(): void
    {
        $this->assertFalse(Schema::hasColumn('tickets', 'category'));
        $this->assertFalse(Schema::hasColumn('tickets', 'priority'));
        $this->assertFalse(Schema::hasColumn('users', 'username'));
        foreach (['tickets', 'daily_reports', 'device_inventories', 'spareparts', 'sparepart_histories', 'maintenance_records', 'access_points'] as $table) {
            $this->assertFalse(Schema::hasColumn($table, 'hotel'));
            $this->assertTrue(Schema::hasColumn($table, 'hotel_id'));
        }

        $support = User::factory()->create([
            'role' => 'support',
        ]);

        $this->actingAs($support)
            ->post(route('support.devices.store'), [
                'hotel' => 'Hotel 88 Kedungsari',
                'device_type' => 'Laptop',
                'status' => 'Maintenance',
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($support)
            ->post(route('support.devices.store'), [
                'hotel' => 'Hotel 88 Kedungsari',
                'device_type' => 'Laptop',
                'status' => 'Aktif',
            ])
            ->assertRedirect();

        $device = DeviceInventory::whereHotelName('Hotel 88 Kedungsari')->firstOrFail();

        $this->assertSame('Aktif', $device->status);

        $this->actingAs($support)
            ->post(route('support.maintenance.store'), [
                'device_inventory_id' => $device->id,
                'hotel' => $device->hotel,
                'status' => 'Tidak Aktif',
            ])
            ->assertRedirect(route('support.maintenance'));

        $this->assertDatabaseHas('device_inventories', [
            'id' => $device->id,
            'status' => 'Tidak Aktif',
        ]);
        $this->assertDatabaseHas('maintenance_records', [
            'device_inventory_id' => $device->id,
            'status' => 'Tidak Aktif',
        ]);
    }

    public function test_monthly_report_signatures_follow_each_hotel_configuration(): void
    {
        $support = User::factory()->create([
            'role' => 'support',
        ]);
        $manager = User::factory()->create([
            'role' => 'manager',
        ]);
        $hotelSignatureTitles = [
            'Hotel Luminor Sidoarjo' => ['Chief Engineering', 'Chief Accounting', 'General Manager'],
            'Hotel Luminor Jemursari' => ['Engineering', 'Chief Accounting', 'General Manager'],
            'Hotel 88 Kedungsari' => ['Engineering', 'Chief Accounting', 'Hotel Manager'],
            'Hotel 88 Embong Malang' => ['Engineering', 'Chief Accounting', 'Hotel Manager'],
            'Hotel 88 Embong Kenongo' => ['Engineering', 'Chief Accounting', 'Hotel Manager'],
        ];
        $signatureNames = [
            'Fardan Fariha',
            'Dony Prasetyo',
            'Safuwan',
            'Erma Anindya',
            'Intan Alice',
            'Andry Agustianto',
            'Yani Purwanti',
            'Irma Rositawati',
            'Danu',
            'Vita Puspita',
            'Dhe Nia Firdaus',
            'Faisal Rahmat',
            'Yofan Andrian',
            'Suhadi',
        ];
        $exporters = [
            [$support, 'support.reports.export.monthly'],
            [$manager, 'manager.reports.export.monthly'],
        ];

        foreach ($exporters as [$user, $route]) {
            foreach ($hotelSignatureTitles as $hotel => $expectedTitles) {
                $response = $this->actingAs($user)
                    ->get(route($route, [
                        'hotel' => $hotel,
                        'month' => 5,
                        'year' => 2026,
                    ]))
                    ->assertOk();
                $tempPath = tempnam(sys_get_temp_dir(), 'helpdesk-report-test-');
                file_put_contents($tempPath, $response->getContent());
                $zip = new \ZipArchive;

                try {
                    $this->assertTrue($zip->open($tempPath) === true);

                    foreach (['xl/worksheets/sheet2.xml', 'xl/worksheets/sheet3.xml'] as $worksheet) {
                        $xml = $zip->getFromName($worksheet);

                        $this->assertIsString($xml);
                        $this->assertStringContainsString('Dibuat Oleh,', $xml);
                        $this->assertStringContainsString('Cluster IT Manager', $xml);

                        foreach ($expectedTitles as $expectedTitle) {
                            $this->assertStringContainsString($expectedTitle, $xml);
                        }

                        foreach ($signatureNames as $signatureName) {
                            $this->assertStringNotContainsString($signatureName, $xml);
                        }
                    }

                    $this->assertFalse($zip->locateName('xl/media/ttd-fardan-fariha.png'));
                    $this->assertFalse($zip->locateName('xl/drawings/drawing1.xml'));
                    $this->assertFalse($zip->locateName('xl/drawings/drawing2.xml'));
                    $this->assertFalse($zip->locateName('xl/worksheets/_rels/sheet2.xml.rels'));
                    $this->assertFalse($zip->locateName('xl/worksheets/_rels/sheet3.xml.rels'));
                    $this->assertStringNotContainsString('image/png', $zip->getFromName('[Content_Types].xml'));
                    $this->assertMatchesRegularExpression('/<col min="5" max="5" width="(?:1[4-9]|[2-9][0-9])(?:\.[0-9]+)?"/', $zip->getFromName('xl/worksheets/sheet3.xml'));
                } finally {
                    $zip->close();
                    @unlink($tempPath);
                }
            }
        }
    }
}

<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\SupportController;
use App\Models\HelpdeskNotification;
use App\Models\Hotel;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/', fn () => redirect()->route('dashboard'));

Route::get('/dashboard/notifications', function () {
    $period = request('period', 'day');
    $period = in_array($period, ['day', 'week', 'month'], true) ? $period : 'day';
    $dateRange = match ($period) {
        'week' => [now()->startOfWeek(), now()->endOfWeek()],
        'month' => [now()->startOfMonth(), now()->endOfMonth()],
        default => [now()->startOfDay(), now()->endOfDay()],
    };

    $notifications = HelpdeskNotification::query()
        ->where('user_id', auth()->id())
        ->where('type', '!=', 'chat')
        ->whereBetween('created_at', $dateRange)
        ->latest()
        ->get()
        ->map(fn (HelpdeskNotification $notification) => [
            'body' => $notification->body,
            'time' => $notification->created_at?->format('d - m - Y H:i'),
        ]);

    return response()->json([
        'notifications' => $notifications,
    ]);
})->middleware('auth')->name('dashboard.notifications');

Route::get('/dashboard/ticket-summary', function () {
    Ticket::markOverdueTickets();

    $user = auth()->user();
    $period = request('period', 'month');
    $period = in_array($period, ['week', 'month'], true) ? $period : 'month';
    $dateRange = $period === 'week'
        ? [now()->startOfWeek(), now()->endOfWeek()]
        : [now()->startOfMonth(), now()->endOfMonth()];
    $suffix = $period === 'week' ? 'Minggu Ini' : 'Bulan Ini';
    $hotelId = request('hotel');
    $hotelId = is_numeric($hotelId) && Hotel::query()->whereKey((int) $hotelId)->exists()
        ? (int) $hotelId
        : null;

    $ticketQuery = Ticket::query()
        ->when($user->role === 'employee', fn ($query) => $query->where('user_id', $user->id))
        ->when($user->role !== 'employee' && $hotelId, fn ($query) => $query->where('hotel_id', $hotelId))
        ->whereBetween('reported_at', $dateRange);

    return response()->json([
        'stats' => [
            'new' => (clone $ticketQuery)->where('status', 'baru')->count(),
            'total' => (clone $ticketQuery)->count(),
            'done' => (clone $ticketQuery)->where('status', 'selesai')->count(),
            'process' => (clone $ticketQuery)->whereIn('status', ['proses', 'konfirmasi', 'overdue'])->count(),
            'cancel' => (clone $ticketQuery)->where('status', 'batal')->count(),
        ],
        'labels' => [
            'total' => "Total Tiket {$suffix}",
            'done' => "Total Tiket Selesai {$suffix}",
            'process' => "Total Tiket Proses {$suffix}",
            'cancel' => "Total Tiket Batal {$suffix}",
        ],
    ]);
})->middleware('auth')->name('dashboard.ticket-summary');

Route::get('/dashboard', function () {
    Ticket::markOverdueTickets();

    $user = auth()->user();
    $period = request('period', 'month');
    $period = in_array($period, ['week', 'month'], true) ? $period : 'month';
    $hotelId = request('hotel');
    $hotelId = is_numeric($hotelId) && Hotel::query()->whereKey((int) $hotelId)->exists()
        ? (int) $hotelId
        : null;
    $notificationPeriod = request('notification_period', 'day');
    $notificationPeriod = in_array($notificationPeriod, ['day', 'week', 'month'], true) ? $notificationPeriod : 'day';
    $dateRange = $period === 'week'
        ? [now()->startOfWeek(), now()->endOfWeek()]
        : [now()->startOfMonth(), now()->endOfMonth()];
    $notificationDateRange = match ($notificationPeriod) {
        'week' => [now()->startOfWeek(), now()->endOfWeek()],
        'month' => [now()->startOfMonth(), now()->endOfMonth()],
        default => [now()->startOfDay(), now()->endOfDay()],
    };
    $ticketQuery = Ticket::query()
        ->when($user->role === 'employee', fn ($query) => $query->where('user_id', $user->id))
        ->when($user->role !== 'employee' && $hotelId, fn ($query) => $query->where('hotel_id', $hotelId))
        ->whereBetween('reported_at', $dateRange);
    $todayTickets = Ticket::query()
        ->when($user->role === 'employee', fn ($query) => $query->where('user_id', $user->id))
        ->whereDate('reported_at', today())
        ->latest('updated_at')
        ->get();
    $dashboardNotifications = HelpdeskNotification::query()
        ->where('user_id', $user->id)
        ->where('type', '!=', 'chat')
        ->whereBetween('created_at', $notificationDateRange)
        ->latest()
        ->get();
    $topbarNotifications = HelpdeskNotification::query()
        ->where('user_id', $user->id)
        ->where('type', '!=', 'chat')
        ->whereDate('created_at', today())
        ->latest()
        ->take(8)
        ->get();
    $supportTicketQuery = Ticket::query()
        ->when($hotelId, fn ($query) => $query->where('hotel_id', $hotelId))
        ->whereBetween('reported_at', $dateRange);
    $supportTodayTickets = Ticket::query()
        ->whereDate('reported_at', today())
        ->whereIn('status', ['baru', 'proses', 'konfirmasi', 'overdue'])
        ->latest('updated_at')
        ->get();
    $picTickets = User::query()
        ->join('it_supports', 'it_supports.user_id', '=', 'users.id')
        ->select('users.*')
        ->where('users.role', 'support')
        ->withCount(['assignedTickets as active_tickets_count' => fn ($query) => $query->whereIn('status', ['baru', 'proses', 'konfirmasi', 'overdue'])])
        ->with(['assignedTickets' => fn ($query) => $query
            ->whereIn('status', ['baru', 'proses', 'konfirmasi', 'overdue'])
            ->orderBy('reported_at')
            ->orderBy('ticket_code')
            ->select('id', 'ticket_code', 'assigned_to', 'report', 'status', 'priority_override')])
        ->orderByDesc('active_tickets_count')
        ->orderBy('it_supports.name')
        ->take(5)
        ->get();
    $unreadTodayNotifications = $user->helpdeskNotifications()
        ->whereDate('created_at', today())
        ->where('type', '!=', 'chat')
        ->whereNull('read_at')
        ->count();
    $unreadChatNotifications = $user->helpdeskNotifications()
        ->where('type', 'chat')
        ->whereNull('read_at')
        ->exists();
    $dashboardHotels = Hotel::query()
        ->active()
        ->orderBy('name')
        ->get(['id', 'name']);

    return view('dashboard', [
        'activeRole' => $user->role,
        'roleLabel' => $user->roleLabel(),
        'userInitials' => $user->initials(),
        'period' => $period,
        'selectedHotel' => $hotelId,
        'dashboardHotels' => $dashboardHotels,
        'notificationPeriod' => $notificationPeriod,
        'employeeStats' => [
            'new' => (clone $ticketQuery)->where('status', 'baru')->count(),
            'total' => (clone $ticketQuery)->count(),
            'done' => (clone $ticketQuery)->where('status', 'selesai')->count(),
            'process' => (clone $ticketQuery)->whereIn('status', ['proses', 'konfirmasi', 'overdue'])->count(),
            'cancel' => (clone $ticketQuery)->where('status', 'batal')->count(),
        ],
        'supportStats' => [
            'new' => (clone $supportTicketQuery)->where('status', 'baru')->count(),
            'total' => (clone $supportTicketQuery)->count(),
            'done' => (clone $supportTicketQuery)->where('status', 'selesai')->count(),
            'process' => (clone $supportTicketQuery)->whereIn('status', ['proses', 'konfirmasi', 'overdue'])->count(),
            'cancel' => (clone $supportTicketQuery)->where('status', 'batal')->count(),
        ],
        'managerStats' => [
            'new' => (clone $ticketQuery)->where('status', 'baru')->count(),
            'total' => (clone $ticketQuery)->count(),
            'done' => (clone $ticketQuery)->where('status', 'selesai')->count(),
            'process' => (clone $ticketQuery)->whereIn('status', ['proses', 'konfirmasi', 'overdue'])->count(),
            'cancel' => (clone $ticketQuery)->where('status', 'batal')->count(),
        ],
        'picTickets' => $picTickets,
        'managerTodayTickets' => $todayTickets,
        'managerNotifications' => $dashboardNotifications,
        'supportTodayTickets' => $supportTodayTickets,
        'todayTickets' => $todayTickets,
        'employeeNotifications' => $dashboardNotifications,
        'supportNotifications' => $dashboardNotifications,
        'topbarNotifications' => $topbarNotifications,
        'unreadNotifications' => $unreadTodayNotifications,
        'unreadChatNotifications' => $unreadChatNotifications,
    ]);
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->prefix('employee')->name('employee.')->group(function () {
    Route::get('/tickets', [EmployeeController::class, 'tickets'])->name('tickets.index');
    Route::get('/tickets/create', [EmployeeController::class, 'createTicket'])->name('tickets.create');
    Route::post('/tickets', [EmployeeController::class, 'storeTicket'])->name('tickets.store');
    Route::patch('/tickets/{ticket}/pin', [EmployeeController::class, 'togglePin'])->name('tickets.pin');
    Route::patch('/tickets/{ticket}/cancel', [EmployeeController::class, 'cancelTicket'])->name('tickets.cancel');
    Route::patch('/tickets/{ticket}/confirm', [EmployeeController::class, 'confirmTicket'])->name('tickets.confirm');
    Route::get('/tickets/{ticket}', [EmployeeController::class, 'ticketDetail'])->name('tickets.show');
    Route::get('/tickets/{ticket}/action', [EmployeeController::class, 'ticketAction'])->name('tickets.action');
    Route::get('/chat', [EmployeeController::class, 'chat'])->name('chat');
    Route::post('/chat', [EmployeeController::class, 'storeMessage'])->name('chat.store');
    Route::post('/notifications/read', [EmployeeController::class, 'readNotifications'])->name('notifications.read');
    Route::post('/notifications/chat/read', [EmployeeController::class, 'readChatNotifications'])->name('notifications.chat.read');
    Route::get('/profile', [EmployeeController::class, 'profile'])->name('profile');
    Route::patch('/profile', [EmployeeController::class, 'updateProfile'])->name('profile.update');
    Route::get('/guide', [EmployeeController::class, 'guide'])->name('guide');
});

Route::middleware('auth')->prefix('support')->name('support.')->group(function () {
    Route::get('/tickets', [SupportController::class, 'tickets'])->name('tickets.index');
    Route::get('/tickets/create', [SupportController::class, 'createTicket'])->name('tickets.create');
    Route::post('/tickets', [SupportController::class, 'storeTicket'])->name('tickets.store');
    Route::patch('/tickets/{ticket}/pin', [SupportController::class, 'togglePin'])->name('tickets.pin');
    Route::patch('/tickets/{ticket}/cancel', [SupportController::class, 'cancelTicket'])->name('tickets.cancel');
    Route::patch('/tickets/{ticket}/confirm', [SupportController::class, 'confirmTicket'])->name('tickets.confirm');
    Route::post('/tickets/{ticket}/progress-notes', [SupportController::class, 'storeTicketProgressNote'])->name('tickets.progress-notes.store');
    Route::get('/tickets/{ticket}', [SupportController::class, 'ticketDetail'])->name('tickets.show');
    Route::get('/tickets/{ticket}/action', [SupportController::class, 'ticketAction'])->name('tickets.action');
    Route::get('/maintenance', [SupportController::class, 'maintenance'])->name('maintenance');
    Route::post('/maintenance', [SupportController::class, 'storeMaintenance'])->name('maintenance.store');
    Route::get('/reports', [SupportController::class, 'reports'])->name('reports');
    Route::get('/reports/export/excel', [SupportController::class, 'exportReportsExcel'])->name('reports.export.excel');
    Route::get('/reports/export/monthly', [SupportController::class, 'exportMonthlyManagement'])->name('reports.export.monthly');
    Route::get('/reports/create', [SupportController::class, 'createReport'])->name('reports.create');
    Route::post('/reports', [SupportController::class, 'storeReport'])->name('reports.store');
    Route::post('/reports/activities', [SupportController::class, 'storeReportActivity'])->name('reports.activities.store');
    Route::get('/reports/{report}', [SupportController::class, 'showReport'])->name('reports.show');
    Route::get('/reports/{report}/edit', [SupportController::class, 'editReport'])->name('reports.edit');
    Route::put('/reports/{report}', [SupportController::class, 'updateReport'])->name('reports.update');
    Route::delete('/reports/{report}', [SupportController::class, 'destroyReport'])->name('reports.destroy');
    Route::get('/devices', [SupportController::class, 'devices'])->name('devices');
    Route::get('/devices/create', [SupportController::class, 'createDevice'])->name('devices.create');
    Route::post('/devices', [SupportController::class, 'storeDevice'])->name('devices.store');
    Route::get('/devices/{device}', [SupportController::class, 'showDevice'])->name('devices.show');
    Route::get('/devices/{device}/edit', [SupportController::class, 'editDevice'])->name('devices.edit');
    Route::put('/devices/{device}', [SupportController::class, 'updateDevice'])->name('devices.update');
    Route::delete('/devices/{device}', [SupportController::class, 'destroyDevice'])->name('devices.destroy');
    Route::get('/spareparts', [SupportController::class, 'spareparts'])->name('spareparts');
    Route::get('/spareparts/{hotel}', [SupportController::class, 'hotelSpareparts'])->name('spareparts.hotel');
    Route::get('/spareparts/{hotel}/create', [SupportController::class, 'createSparepart'])->name('spareparts.create');
    Route::post('/spareparts/{hotel}', [SupportController::class, 'storeSparepart'])->name('spareparts.store');
    Route::get('/spareparts/{hotel}/{sparepart}/edit', [SupportController::class, 'editSparepart'])->name('spareparts.edit');
    Route::put('/spareparts/{hotel}/{sparepart}', [SupportController::class, 'updateSparepart'])->name('spareparts.update');
    Route::delete('/spareparts/{hotel}/{sparepart}', [SupportController::class, 'destroySparepart'])->name('spareparts.destroy');
    Route::get('/chat', [SupportController::class, 'chat'])->name('chat');
    Route::post('/chat', [SupportController::class, 'storeMessage'])->name('chat.store');
    Route::get('/access-points', [SupportController::class, 'accessPoints'])->name('access-points');
    Route::get('/access-points/create', [SupportController::class, 'createAccessPoint'])->name('access-points.create');
    Route::post('/access-points', [SupportController::class, 'storeAccessPoint'])->name('access-points.store');
    Route::get('/access-points/{accessPoint}', [SupportController::class, 'showAccessPoint'])->name('access-points.show');
    Route::get('/access-points/{accessPoint}/edit', [SupportController::class, 'editAccessPoint'])->name('access-points.edit');
    Route::put('/access-points/{accessPoint}', [SupportController::class, 'updateAccessPoint'])->name('access-points.update');
    Route::delete('/access-points/{accessPoint}', [SupportController::class, 'destroyAccessPoint'])->name('access-points.destroy');
    Route::post('/notifications/read', [SupportController::class, 'readNotifications'])->name('notifications.read');
    Route::post('/notifications/chat/read', [SupportController::class, 'readChatNotifications'])->name('notifications.chat.read');
    Route::get('/profile', [SupportController::class, 'profile'])->name('profile');
    Route::patch('/profile', [SupportController::class, 'updateProfile'])->name('profile.update');
    Route::get('/guide', [SupportController::class, 'guide'])->name('guide');
});

Route::middleware('auth')->prefix('manager')->name('manager.')->group(function () {
    Route::get('/tickets', [SupportController::class, 'tickets'])->name('tickets.index');
    Route::get('/tickets/create', [SupportController::class, 'createTicket'])->name('tickets.create');
    Route::post('/tickets', [SupportController::class, 'storeTicket'])->name('tickets.store');
    Route::post('/tickets/report-categories', [SupportController::class, 'storeTicketReportCategory'])->name('tickets.report-categories.store');
    Route::patch('/tickets/{ticket}/report-priority', [SupportController::class, 'updateTicketReportPriority'])->name('tickets.report-priority.update');
    Route::patch('/tickets/{ticket}/pin', [SupportController::class, 'togglePin'])->name('tickets.pin');
    Route::patch('/tickets/{ticket}/plot', [SupportController::class, 'plotTicket'])->name('tickets.plot');
    Route::patch('/tickets/{ticket}/cancel', [SupportController::class, 'cancelTicket'])->name('tickets.cancel');
    Route::patch('/tickets/{ticket}/confirm', [SupportController::class, 'confirmTicket'])->name('tickets.confirm');
    Route::post('/tickets/{ticket}/progress-notes', [SupportController::class, 'storeTicketProgressNote'])->name('tickets.progress-notes.store');
    Route::get('/tickets/{ticket}', [SupportController::class, 'ticketDetail'])->name('tickets.show');
    Route::get('/tickets/{ticket}/action', [SupportController::class, 'ticketAction'])->name('tickets.action');
    Route::get('/maintenance', [SupportController::class, 'maintenance'])->name('maintenance');
    Route::post('/maintenance', [SupportController::class, 'storeMaintenance'])->name('maintenance.store');
    Route::get('/reports', [SupportController::class, 'reports'])->name('reports');
    Route::get('/reports/export/excel', [SupportController::class, 'exportReportsExcel'])->name('reports.export.excel');
    Route::get('/reports/export/monthly', [SupportController::class, 'exportMonthlyManagement'])->name('reports.export.monthly');
    Route::get('/reports/create', [SupportController::class, 'createReport'])->name('reports.create');
    Route::post('/reports', [SupportController::class, 'storeReport'])->name('reports.store');
    Route::post('/reports/activities', [SupportController::class, 'storeReportActivity'])->name('reports.activities.store');
    Route::get('/reports/{report}', [SupportController::class, 'showReport'])->name('reports.show');
    Route::get('/reports/{report}/edit', [SupportController::class, 'editReport'])->name('reports.edit');
    Route::put('/reports/{report}', [SupportController::class, 'updateReport'])->name('reports.update');
    Route::delete('/reports/{report}', [SupportController::class, 'destroyReport'])->name('reports.destroy');
    Route::get('/devices', [SupportController::class, 'devices'])->name('devices');
    Route::get('/devices/create', [SupportController::class, 'createDevice'])->name('devices.create');
    Route::post('/devices', [SupportController::class, 'storeDevice'])->name('devices.store');
    Route::get('/devices/{device}', [SupportController::class, 'showDevice'])->name('devices.show');
    Route::get('/devices/{device}/edit', [SupportController::class, 'editDevice'])->name('devices.edit');
    Route::put('/devices/{device}', [SupportController::class, 'updateDevice'])->name('devices.update');
    Route::delete('/devices/{device}', [SupportController::class, 'destroyDevice'])->name('devices.destroy');
    Route::get('/spareparts', [SupportController::class, 'spareparts'])->name('spareparts');
    Route::get('/spareparts/{hotel}', [SupportController::class, 'hotelSpareparts'])->name('spareparts.hotel');
    Route::get('/spareparts/{hotel}/create', [SupportController::class, 'createSparepart'])->name('spareparts.create');
    Route::post('/spareparts/{hotel}', [SupportController::class, 'storeSparepart'])->name('spareparts.store');
    Route::get('/spareparts/{hotel}/{sparepart}/edit', [SupportController::class, 'editSparepart'])->name('spareparts.edit');
    Route::put('/spareparts/{hotel}/{sparepart}', [SupportController::class, 'updateSparepart'])->name('spareparts.update');
    Route::delete('/spareparts/{hotel}/{sparepart}', [SupportController::class, 'destroySparepart'])->name('spareparts.destroy');
    Route::get('/chat', [SupportController::class, 'chat'])->name('chat');
    Route::post('/chat', [SupportController::class, 'storeMessage'])->name('chat.store');
    Route::get('/access-points', [SupportController::class, 'accessPoints'])->name('access-points');
    Route::get('/access-points/create', [SupportController::class, 'createAccessPoint'])->name('access-points.create');
    Route::post('/access-points', [SupportController::class, 'storeAccessPoint'])->name('access-points.store');
    Route::get('/access-points/{accessPoint}', [SupportController::class, 'showAccessPoint'])->name('access-points.show');
    Route::get('/access-points/{accessPoint}/edit', [SupportController::class, 'editAccessPoint'])->name('access-points.edit');
    Route::put('/access-points/{accessPoint}', [SupportController::class, 'updateAccessPoint'])->name('access-points.update');
    Route::delete('/access-points/{accessPoint}', [SupportController::class, 'destroyAccessPoint'])->name('access-points.destroy');
    Route::get('/hotels', [SupportController::class, 'hotelsManager'])->name('hotels');
    Route::get('/hotels/create', [SupportController::class, 'createHotel'])->name('hotels.create');
    Route::post('/hotels', [SupportController::class, 'storeHotel'])->name('hotels.store');
    Route::get('/hotels/{hotel}/edit', [SupportController::class, 'editHotel'])->name('hotels.edit');
    Route::put('/hotels/{hotel}', [SupportController::class, 'updateHotel'])->name('hotels.update');
    Route::delete('/hotels/{hotel}', [SupportController::class, 'destroyHotel'])->name('hotels.destroy');
    Route::get('/accounts', [SupportController::class, 'accounts'])->name('accounts');
    Route::get('/accounts/create', [SupportController::class, 'createAccount'])->name('accounts.create');
    Route::post('/accounts', [SupportController::class, 'storeAccount'])->name('accounts.store');
    Route::get('/accounts/{user}', [SupportController::class, 'showAccount'])->name('accounts.show');
    Route::get('/accounts/{user}/edit', [SupportController::class, 'editAccount'])->name('accounts.edit');
    Route::put('/accounts/{user}', [SupportController::class, 'updateAccount'])->name('accounts.update');
    Route::delete('/accounts/{user}', [SupportController::class, 'destroyAccount'])->name('accounts.destroy');
    Route::post('/notifications/read', [SupportController::class, 'readNotifications'])->name('notifications.read');
    Route::post('/notifications/chat/read', [SupportController::class, 'readChatNotifications'])->name('notifications.chat.read');
    Route::get('/profile', [SupportController::class, 'profile'])->name('profile');
    Route::patch('/profile', [SupportController::class, 'updateProfile'])->name('profile.update');
    Route::get('/guide', [SupportController::class, 'guide'])->name('guide');
});

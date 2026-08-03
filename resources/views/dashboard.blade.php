<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Helpdesk IT - Waringin Hospitality</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="sidebar-collapsed" data-active-role="{{ $activeRole }}" data-realtime-user-id="{{ auth()->id() }}">
    @php
        $unreadChatNotifications = $unreadChatNotifications ?? false;
        $routePrefix = $activeRole === 'manager' ? 'manager' : 'support';
        $profileHref = in_array($activeRole, ['support', 'manager'], true) ? route($routePrefix.'.profile') : route('employee.profile');
        $guideHref = in_array($activeRole, ['support', 'manager'], true) ? route($routePrefix.'.guide') : route('employee.guide');
    @endphp

    <svg aria-hidden="true" class="icon-sprite">
        <symbol id="icon-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
        <symbol id="icon-dashboard" viewBox="0 0 24 24"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/></symbol>
        <symbol id="icon-ticket" viewBox="0 0 24 24"><path d="M4 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2a3 3 0 0 0 0 6v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a3 3 0 0 0 0-6zM9 8v8"/></symbol>
        <symbol id="icon-tools" viewBox="0 0 24 24"><path d="m14.7 6.3 3-3a4 4 0 0 1-5 5l-7.4 7.4a2 2 0 1 0 3 3l7.4-7.4a4 4 0 0 1 5 5l-3 3M5 5l4 4M3 7l4-4"/></symbol>
        <symbol id="icon-report" viewBox="0 0 24 24"><path d="M7 3h8l4 4v14H7zM15 3v5h4M10 13h6M10 17h6"/></symbol>
        <symbol id="icon-device" viewBox="0 0 24 24"><path d="M5 5h14v10H5zM8 19h8M12 15v4"/></symbol>
        <symbol id="icon-hotel" viewBox="0 0 24 24"><path d="M4 21h16M6 21V5h9v16M15 9h3v12M9 8h3M9 12h3M9 16h3"/></symbol>
        <symbol id="icon-sparepart" viewBox="0 0 24 24"><path d="M12 3 4 7v10l8 4 8-4V7zM8 9h8v6H8z"/></symbol>
        <symbol id="icon-users" viewBox="0 0 24 24"><path d="M16 11a4 4 0 1 0-8 0M4 21a8 8 0 0 1 16 0M18 8a3 3 0 0 1 2 5M20 21a6 6 0 0 0-4-5"/></symbol>
        <symbol id="icon-chat" viewBox="0 0 24 24"><path d="M4 5h16v11H8l-4 4zM8 9h8M8 13h6"/></symbol>
        <symbol id="icon-wifi" viewBox="0 0 24 24"><path d="M4 9a12 12 0 0 1 16 0M7 12a8 8 0 0 1 10 0M10 15a4 4 0 0 1 4 0M12 19h.01"/></symbol>
        <symbol id="icon-profile" viewBox="0 0 24 24"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0"/></symbol>
        <symbol id="icon-help" viewBox="0 0 24 24"><path d="M9.5 9a3 3 0 1 1 4.2 2.8c-1 .6-1.7 1.2-1.7 2.7M12 18h.01M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20z"/></symbol>
        <symbol id="icon-logout" viewBox="0 0 24 24"><path d="M10 17v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v2M15 7l5 5-5 5M20 12H8"/></symbol>
        <symbol id="icon-filter" viewBox="0 0 24 24"><path d="M4 6h16M8 12h8M11 18h2"/></symbol>
        <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M18 9a6 6 0 1 0-12 0c0 7-3 7-3 7h18s-3 0-3-7M10 20h4"/></symbol>
        <symbol id="icon-check" viewBox="0 0 24 24"><path d="m5 12 5 5L20 7"/></symbol>
        <symbol id="icon-refresh" viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-3-6.7M21 4v6h-6"/></symbol>
        <symbol id="icon-x" viewBox="0 0 24 24"><path d="m5 5 14 14M19 5 5 19"/></symbol>
        <symbol id="icon-calendar" viewBox="0 0 24 24"><path d="M7 3v4M17 3v4M4 8h16M5 5h14v16H5zM8 12h2M12 12h2M16 12h2M8 16h2M12 16h2"/></symbol>
    </svg>

    <div class="app-shell">
        <aside class="sidebar" aria-label="Navigasi utama">
            <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Buka menu" aria-expanded="false">
                <svg class="icon"><use href="#icon-menu"></use></svg>
                <span class="menu-text">Menu</span>
            </button>

            <nav class="sidebar-nav" aria-label="Menu role">
                <div class="role-menu {{ $activeRole === 'manager' ? 'active' : '' }}" data-role-menu="manager">
                    <a class="side-link active" href="{{ route('dashboard') }}" title="Dashboard"><svg class="icon"><use href="#icon-dashboard"></use></svg><span>Dashboard</span></a>
                    <a class="side-link" href="{{ route('manager.tickets.index') }}" title="Tiket"><svg class="icon"><use href="#icon-ticket"></use></svg><span>Tiket</span></a>
                    <a class="side-link" href="{{ route('manager.reports') }}" title="Report"><svg class="icon"><use href="#icon-report"></use></svg><span>Report</span></a>
                    <a class="side-link" href="{{ route('manager.maintenance') }}" title="Maintenance"><svg class="icon"><use href="#icon-tools"></use></svg><span>Maintenance</span></a>
                    <a class="side-link" href="{{ route('manager.devices') }}" title="Kelola Perangkat"><svg class="icon"><use href="#icon-device"></use></svg><span>Kelola Perangkat</span></a>
                    <a class="side-link" href="{{ route('manager.spareparts') }}" title="Sparepart"><svg class="icon"><use href="#icon-sparepart"></use></svg><span>Sparepart</span></a>
                    <a class="side-link" href="{{ route('manager.access-points') }}" title="Access Point"><svg class="icon"><use href="#icon-wifi"></use></svg><span>Access Point</span></a>
                    <a class="side-link" href="{{ route('manager.hotels') }}" title="Kelola Hotel"><svg class="icon"><use href="#icon-hotel"></use></svg><span>Kelola Hotel</span></a>
                    <a class="side-link" href="{{ route('manager.accounts') }}" title="Kelola Akun"><svg class="icon"><use href="#icon-users"></use></svg><span>Kelola Akun</span></a>
                    <a class="side-link" href="{{ route('manager.chat') }}" title="Chat" data-chat-nav-link>
                        <svg class="icon"><use href="#icon-chat"></use></svg>
                        @if ($activeRole === 'manager' && $unreadChatNotifications)
                            <b class="chat-unread-dot" aria-label="Chat belum dibaca"></b>
                        @endif
                        <span>Chat</span>
                    </a>
                </div>

                <div class="role-menu {{ $activeRole === 'support' ? 'active' : '' }}" data-role-menu="support">
                    <a class="side-link active" href="{{ route('dashboard') }}" title="Dashboard"><svg class="icon"><use href="#icon-dashboard"></use></svg><span>Dashboard</span></a>
                    <a class="side-link" href="{{ route($routePrefix.'.tickets.index') }}" title="Tiket"><svg class="icon"><use href="#icon-ticket"></use></svg><span>Tiket</span></a>
                    <a class="side-link" href="{{ route($routePrefix.'.reports') }}" title="Report"><svg class="icon"><use href="#icon-report"></use></svg><span>Report</span></a>
                    <a class="side-link" href="{{ route($routePrefix.'.maintenance') }}" title="Maintenance"><svg class="icon"><use href="#icon-tools"></use></svg><span>Maintenance</span></a>
                    <a class="side-link" href="{{ route($routePrefix.'.devices') }}" title="Kelola Perangkat"><svg class="icon"><use href="#icon-device"></use></svg><span>Kelola Perangkat</span></a>
                    <a class="side-link" href="{{ route($routePrefix.'.spareparts') }}" title="Sparepart"><svg class="icon"><use href="#icon-sparepart"></use></svg><span>Sparepart</span></a>
                    <a class="side-link" href="{{ route($routePrefix.'.access-points') }}" title="Access Point"><svg class="icon"><use href="#icon-wifi"></use></svg><span>Access Point</span></a>
                    <a class="side-link" href="{{ route($routePrefix.'.chat') }}" title="Chat" data-chat-nav-link>
                        <svg class="icon"><use href="#icon-chat"></use></svg>
                        @if ($activeRole === 'support' && $unreadChatNotifications)
                            <b class="chat-unread-dot" aria-label="Chat belum dibaca"></b>
                        @endif
                        <span>Chat</span>
                    </a>
                </div>

                <div class="role-menu {{ $activeRole === 'employee' ? 'active' : '' }}" data-role-menu="employee">
                    <a class="side-link active" href="{{ route('dashboard') }}" title="Dashboard"><svg class="icon"><use href="#icon-dashboard"></use></svg><span>Dashboard</span></a>
                    <a class="side-link" href="{{ route('employee.tickets.index') }}" title="Tiket"><svg class="icon"><use href="#icon-ticket"></use></svg><span>Tiket</span></a>
                    <a class="side-link" href="{{ route('employee.chat') }}" title="Chat" data-chat-nav-link>
                        <svg class="icon"><use href="#icon-chat"></use></svg>
                        @if ($activeRole === 'employee' && $unreadChatNotifications)
                            <b class="chat-unread-dot" aria-label="Chat belum dibaca"></b>
                        @endif
                        <span>Chat</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <a class="side-link" href="{{ $profileHref }}" title="Profil"><svg class="icon"><use href="#icon-profile"></use></svg><span>Profil</span></a>
                <a class="side-link" href="{{ $guideHref }}" title="Panduan"><svg class="icon"><use href="#icon-help"></use></svg><span>Panduan</span></a>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button class="side-link" type="submit" title="Logout" data-confirm data-confirm-title="Ingin Logout?" data-confirm-yes="Ya" data-confirm-no="Tidak"><svg class="icon"><use href="#icon-logout"></use></svg><span>Logout</span></button>
                </form>
            </div>
        </aside>

        <main class="main-content">
            <header class="employee-topbar">
                <div class="employee-topbar-title">
                    @include('partials.brand-lockup')
                    <div class="page-context">
                        <h1>Dashboard / Overview</h1>
                        <span id="roleSubtitle">{{ $roleLabel }}</span>
                    </div>
                </div>

                <div class="topbar-right">
                    @include('partials.notification-dropdown')
                    <a class="user-chip text-decoration-none text-reset" href="{{ $profileHref }}">
                        <div class="avatar" id="roleAvatar" data-has-photo="{{ auth()->user()->profile_photo_url ? 'true' : 'false' }}">
                            @include('partials.profile-avatar', ['user' => auth()->user()])
                        </div>
                        <div class="d-none d-lg-block">
                            <div class="fw-bold" id="roleName">{{ auth()->user()->name }}</div>
                            <div class="small text-muted">{{ auth()->user()->hotel_unit ?? 'Waringin Hospitality' }}</div>
                        </div>
                    </a>
                </div>
            </header>

            <div class="dashboard-canvas">
                <section class="filter-row">
                    <div class="filter-dropdown">
                        <label for="periodFilter">Filter</label>
                        <select id="periodFilter" name="period" data-dashboard-period data-url="{{ route('dashboard.ticket-summary') }}">
                            <option value="week" @selected(($period ?? 'month') === 'week')>Per Minggu</option>
                            <option value="month" @selected(($period ?? 'month') === 'month')>Per Bulan</option>
                        </select>
                    </div>
                    @if (in_array($activeRole, ['support', 'manager'], true))
                        <div class="filter-dropdown">
                            <label for="hotelFilter">Hotel</label>
                            <select id="hotelFilter" name="hotel" data-dashboard-hotel>
                                <option value="all" @selected(blank($selectedHotel ?? null))>Semua Hotel</option>
                                @foreach (($dashboardHotels ?? collect()) as $hotel)
                                    <option value="{{ $hotel->id }}" @selected(($selectedHotel ?? null) === $hotel->id)>{{ $hotel->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </section>

                <div class="tab-content">
                    <section class="tab-pane fade {{ $activeRole === 'manager' ? 'show active' : '' }}" id="manager-pane" role="tabpanel" tabindex="0">
                        <div class="metric-strip">
                            <article class="stat-card blue">
                                <strong data-dashboard-stat="new">{{ $managerStats['new'] ?? 0 }}</strong>
                                <span>Total Tiket Baru</span>
                                <svg class="stat-icon"><use href="#icon-ticket"></use></svg>
                            </article>
                            <article class="stat-card violet">
                                <strong data-dashboard-stat="total">{{ $managerStats['total'] ?? 0 }}</strong>
                                <span data-dashboard-label="total">Total Tiket {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-calendar"></use></svg>
                            </article>
                            <article class="stat-card green">
                                <strong data-dashboard-stat="done">{{ $managerStats['done'] ?? 0 }}</strong>
                                <span data-dashboard-label="done">Total Tiket Selesai {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-check"></use></svg>
                            </article>
                            <article class="stat-card amber">
                                <strong data-dashboard-stat="process">{{ $managerStats['process'] ?? 0 }}</strong>
                                <span data-dashboard-label="process">Total Tiket Proses {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-refresh"></use></svg>
                            </article>
                            <article class="stat-card red">
                                <strong data-dashboard-stat="cancel">{{ $managerStats['cancel'] ?? 0 }}</strong>
                                <span data-dashboard-label="cancel">Total Tiket Batal {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-x"></use></svg>
                            </article>
                        </div>

                        <div class="dashboard-grid manager-grid">
                            <section class="board-panel ticket-board">
                                <div class="board-header">
                                    <div class="board-title"><svg class="icon"><use href="#icon-ticket"></use></svg><h2>Tiket Hari Ini</h2></div>
                                </div>
                                <div class="board-scroll">
                                    @forelse (($managerTodayTickets ?? collect()) as $ticket)
                                        <div class="ticket-row">
                                            <div>
                                                <strong>#{{ $ticket->ticket_code }} - {{ $ticket->report }} - {{ $ticket->reported_at?->format('d/m/Y') }}</strong>
                                                <span>{{ $ticket->hotel }}{{ $ticket->assignee ? ' - '.$ticket->assignee->name : ' - Belum diplot' }}</span>
                                            </div>
                                            <span class="status-pill {{ $ticket->statusClass() }}">{{ $ticket->statusLabel() }}</span>
                                        </div>
                                    @empty
                                        <div class="empty-message">Belum ada tiket hari ini</div>
                                    @endforelse
                                </div>
                            </section>

                            <section class="board-panel">
                                <div class="board-header">
                                    <div class="board-title"><svg class="icon"><use href="#icon-bell"></use></svg><h2>Notifikasi</h2></div>
                                    <div class="notification-period-form">
                                        <select data-notification-period data-url="{{ route('dashboard.notifications') }}" aria-label="Filter notifikasi">
                                            <option value="day" @selected(($notificationPeriod ?? 'day') === 'day')>Hari Ini</option>
                                            <option value="week" @selected(($notificationPeriod ?? 'day') === 'week')>Per Minggu</option>
                                            <option value="month" @selected(($notificationPeriod ?? 'day') === 'month')>Per Bulan</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="board-scroll notice-list" data-notification-list>
                                    @forelse (($managerNotifications ?? collect()) as $notification)
                                        <p>
                                            {{ $notification->body }}
                                            <span class="notice-time">{{ $notification->created_at?->format('d - m - Y H:i') }}</span>
                                        </p>
                                    @empty
                                        <div class="empty-message">Belum ada notifikasi.</div>
                                    @endforelse
                                </div>
                            </section>

                            <section class="board-panel">
                                <div class="board-header">
                                    <div class="board-title"><svg class="icon"><use href="#icon-users"></use></svg><h2>PIC Tiket</h2></div>
                                </div>
                                <div class="pic-list">
                                    @forelse (($picTickets ?? collect()) as $pic)
                                        <div>
                                            <strong>{{ $pic->name }}</strong>
                                            <span>{{ $pic->active_tickets_count }} tiket aktif</span>
                                            @if ($pic->assignedTickets->isNotEmpty())
                                                <div class="pic-ticket-codes" aria-label="Kode tiket aktif {{ $pic->name }}">
                                                    @foreach ($pic->assignedTickets as $ticket)
                                                        <a
                                                            class="ticket-id-priority {{ $ticket->priorityClass() }} {{ $ticket->status === 'overdue' ? 'is-overdue' : '' }}"
                                                            href="{{ route('manager.tickets.show', $ticket) }}"
                                                            title="{{ $ticket->report }} - {{ $ticket->priorityLabel() }} - {{ $ticket->statusLabel() }}"
                                                        >
                                                            #{{ $ticket->ticket_code }}
                                                            @if ($ticket->status === 'overdue')
                                                                <small>Overdue</small>
                                                            @endif
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        <div><strong>Belum ada PIC</strong><span>0 tiket aktif</span></div>
                                    @endforelse
                                </div>
                            </section>

                        </div>
                    </section>

                    <section class="tab-pane fade {{ $activeRole === 'support' ? 'show active' : '' }}" id="support-pane" role="tabpanel" tabindex="0">
                        <div class="metric-strip">
                            <article class="stat-card blue">
                                <strong data-dashboard-stat="new">{{ $supportStats['new'] ?? 0 }}</strong>
                                <span>Total Tiket Baru</span>
                                <svg class="stat-icon"><use href="#icon-ticket"></use></svg>
                            </article>
                            <article class="stat-card violet">
                                <strong data-dashboard-stat="total">{{ $supportStats['total'] ?? 0 }}</strong>
                                <span data-dashboard-label="total">Total Tiket {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-calendar"></use></svg>
                            </article>
                            <article class="stat-card green">
                                <strong data-dashboard-stat="done">{{ $supportStats['done'] ?? 0 }}</strong>
                                <span data-dashboard-label="done">Total Tiket Selesai {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-check"></use></svg>
                            </article>
                            <article class="stat-card amber">
                                <strong data-dashboard-stat="process">{{ $supportStats['process'] ?? 0 }}</strong>
                                <span data-dashboard-label="process">Total Tiket Proses {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-refresh"></use></svg>
                            </article>
                            <article class="stat-card red">
                                <strong data-dashboard-stat="cancel">{{ $supportStats['cancel'] ?? 0 }}</strong>
                                <span data-dashboard-label="cancel">Total Tiket Batal {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-x"></use></svg>
                            </article>
                        </div>

                        <div class="dashboard-grid support-grid">
                            <section class="board-panel">
                                <div class="board-header">
                                    <div class="board-title"><svg class="icon"><use href="#icon-ticket"></use></svg><h2>Tiket Hari Ini</h2></div>
                                </div>
                                <div class="board-scroll">
                                    @forelse (($supportTodayTickets ?? collect()) as $ticket)
                                        <div class="ticket-row">
                                            <div>
                                                <strong>#{{ $ticket->ticket_code }} - {{ $ticket->report }} - {{ $ticket->reported_at?->format('d/m/Y') }}</strong>
                                                <span>{{ $ticket->department }}</span>
                                            </div>
                                            <span class="status-pill {{ $ticket->statusClass() }}">{{ $ticket->statusLabel() }}</span>
                                        </div>
                                    @empty
                                        <div class="empty-message">Belum ada tiket hari ini</div>
                                    @endforelse
                                </div>
                            </section>

                            <section class="board-panel">
                                <div class="board-header">
                                    <div class="board-title"><svg class="icon"><use href="#icon-bell"></use></svg><h2>Notifikasi</h2></div>
                                    <div class="notification-period-form">
                                        <select data-notification-period data-url="{{ route('dashboard.notifications') }}" aria-label="Filter notifikasi">
                                            <option value="day" @selected(($notificationPeriod ?? 'day') === 'day')>Hari Ini</option>
                                            <option value="week" @selected(($notificationPeriod ?? 'day') === 'week')>Per Minggu</option>
                                            <option value="month" @selected(($notificationPeriod ?? 'day') === 'month')>Per Bulan</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="board-scroll notice-list" data-notification-list>
                                    @forelse (($supportNotifications ?? collect()) as $notification)
                                        <p>
                                            {{ $notification->body }}
                                            <span class="notice-time">{{ $notification->created_at?->format('d - m - Y H:i') }}</span>
                                        </p>
                                    @empty
                                        <div class="empty-message">Belum ada notifikasi.</div>
                                    @endforelse
                                </div>
                            </section>

                        </div>
                    </section>

                    <section class="tab-pane fade {{ $activeRole === 'employee' ? 'show active' : '' }}" id="employee-pane" role="tabpanel" tabindex="0">
                        <div class="metric-strip">
                            <article class="stat-card blue">
                                <strong data-dashboard-stat="new">{{ $employeeStats['new'] ?? 5 }}</strong>
                                <span>Total Tiket Baru</span>
                                <svg class="stat-icon"><use href="#icon-ticket"></use></svg>
                            </article>
                            <article class="stat-card violet">
                                <strong data-dashboard-stat="total">{{ $employeeStats['total'] ?? 5 }}</strong>
                                <span data-dashboard-label="total">Total Tiket {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-calendar"></use></svg>
                            </article>
                            <article class="stat-card green">
                                <strong data-dashboard-stat="done">{{ $employeeStats['done'] ?? 3 }}</strong>
                                <span data-dashboard-label="done">Total Tiket Selesai {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-check"></use></svg>
                            </article>
                            <article class="stat-card amber">
                                <strong data-dashboard-stat="process">{{ $employeeStats['process'] ?? 1 }}</strong>
                                <span data-dashboard-label="process">Total Tiket Proses {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-refresh"></use></svg>
                            </article>
                            <article class="stat-card red">
                                <strong data-dashboard-stat="cancel">{{ $employeeStats['cancel'] ?? 1 }}</strong>
                                <span data-dashboard-label="cancel">Total Tiket Batal {{ ($period ?? 'month') === 'week' ? 'Minggu Ini' : 'Bulan Ini' }}</span>
                                <svg class="stat-icon"><use href="#icon-x"></use></svg>
                            </article>
                        </div>

                        <div class="dashboard-grid employee-grid">
                            <section class="board-panel">
                                <div class="board-header">
                                    <div class="board-title"><svg class="icon"><use href="#icon-ticket"></use></svg><h2>Tiket Hari Ini</h2></div>
                                </div>
                                <div class="board-scroll">
                                    @forelse (($todayTickets ?? collect()) as $ticket)
                                        <div class="ticket-row">
                                            <div>
                                                <strong>#{{ $ticket->ticket_code }} - {{ $ticket->report }} - {{ $ticket->reported_at?->format('d/m/Y') }}</strong>
                                                <span>{{ $ticket->department }}</span>
                                            </div>
                                            <span class="status-pill {{ $ticket->statusClass() }}">{{ $ticket->statusLabel() }}</span>
                                        </div>
                                    @empty
                                        <div class="empty-message">Belum ada tiket hari ini</div>
                                    @endforelse
                                </div>
                            </section>

                            <section class="board-panel">
                                <div class="board-header">
                                    <div class="board-title"><svg class="icon"><use href="#icon-bell"></use></svg><h2>Notifikasi</h2></div>
                                    <div class="notification-period-form">
                                        <select data-notification-period data-url="{{ route('dashboard.notifications') }}" aria-label="Filter notifikasi">
                                            <option value="day" @selected(($notificationPeriod ?? 'day') === 'day')>Hari Ini</option>
                                            <option value="week" @selected(($notificationPeriod ?? 'day') === 'week')>Per Minggu</option>
                                            <option value="month" @selected(($notificationPeriod ?? 'day') === 'month')>Per Bulan</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="board-scroll notice-list" data-notification-list>
                                    @forelse (($employeeNotifications ?? collect()) as $notification)
                                        <p>
                                            {{ $notification->body }}
                                            <span class="notice-time">{{ $notification->created_at?->format('d - m - Y H:i') }}</span>
                                        </p>
                                    @empty
                                        <div class="empty-message">Belum ada notifikasi.</div>
                                    @endforelse
                                </div>
                            </section>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <div class="confirm-overlay" id="confirmDialog" hidden>
        <div class="confirm-box" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
            <strong id="confirmTitle">Konfirmasi</strong>
            <p id="confirmMessage"></p>
            <div class="confirm-actions">
                <button type="button" class="confirm-yes" id="confirmYes">Ya</button>
                <button type="button" class="confirm-no" id="confirmNo">Tidak</button>
            </div>
        </div>
    </div>
</body>
</html>

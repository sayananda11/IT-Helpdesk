<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Karyawan' }} - Waringin Helpdesk</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="sidebar-collapsed employee-page" data-active-role="employee" data-realtime-user-id="{{ auth()->id() }}">
    @php
        $unreadChatNotifications = $unreadChatNotifications
            ?? auth()->user()->helpdeskNotifications()->where('type', 'chat')->whereNull('read_at')->exists();
    @endphp

    <svg aria-hidden="true" class="icon-sprite">
        <symbol id="icon-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
        <symbol id="icon-dashboard" viewBox="0 0 24 24"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/></symbol>
        <symbol id="icon-ticket" viewBox="0 0 24 24"><path d="M4 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2a3 3 0 0 0 0 6v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a3 3 0 0 0 0-6zM9 8v8"/></symbol>
        <symbol id="icon-chat" viewBox="0 0 24 24"><path d="M4 5h16v11H8l-4 4zM8 9h8M8 13h6"/></symbol>
        <symbol id="icon-profile" viewBox="0 0 24 24"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0"/></symbol>
        <symbol id="icon-help" viewBox="0 0 24 24"><path d="M9.5 9a3 3 0 1 1 4.2 2.8c-1 .6-1.7 1.2-1.7 2.7M12 18h.01M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20z"/></symbol>
        <symbol id="icon-logout" viewBox="0 0 24 24"><path d="M10 17v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v2M15 7l5 5-5 5M20 12H8"/></symbol>
        <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M18 9a6 6 0 1 0-12 0c0 7-3 7-3 7h18s-3 0-3-7M10 20h4"/></symbol>
        <symbol id="icon-filter" viewBox="0 0 24 24"><path d="M4 6h16M8 12h8M11 18h2"/></symbol>
        <symbol id="icon-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z"/><path d="M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></symbol>
        <symbol id="icon-eye-off" viewBox="0 0 24 24"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a18.3 18.3 0 0 1-3.1 4.1M6.6 6.7C3.6 8.7 2 12 2 12s3.5 7 10 7a10.8 10.8 0 0 0 4.1-.8"/></symbol>
        <symbol id="icon-pin" viewBox="0 0 24 24"><path d="m14 4 6 6-4 1-4 6-2-2-5 5-1-1 5-5-2-2 6-4z"/></symbol>
        <symbol id="icon-doc" viewBox="0 0 24 24"><path d="M7 3h8l4 4v14H7zM15 3v5h4M10 12h6M10 16h6"/></symbol>
        <symbol id="icon-x" viewBox="0 0 24 24"><path d="m5 5 14 14M19 5 5 19"/></symbol>
        <symbol id="icon-check" viewBox="0 0 24 24"><path d="m5 12 5 5L20 7"/></symbol>
        <symbol id="icon-send" viewBox="0 0 24 24"><path d="m4 4 16 8-16 8 4-8zM8 12h12"/></symbol>
        <symbol id="icon-back" viewBox="0 0 24 24"><path d="M19 12H5M12 5l-7 7 7 7"/></symbol>
        <symbol id="icon-edit" viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16zM13 7l4 4"/></symbol>
    </svg>

    <div class="app-shell">
        <aside class="sidebar" aria-label="Navigasi karyawan">
            <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Buka menu" aria-expanded="false">
                <svg class="icon"><use href="#icon-menu"></use></svg>
                <span class="menu-text">Menu</span>
            </button>

            <nav class="sidebar-nav" aria-label="Menu karyawan">
                <div class="role-menu active" data-role-menu="employee">
                    <a class="side-link {{ ($activeMenu ?? '') === 'dashboard' ? 'active' : '' }}" href="{{ route('dashboard') }}" title="Dashboard"><svg class="icon"><use href="#icon-dashboard"></use></svg><span>Dashboard</span></a>
                    <a class="side-link {{ ($activeMenu ?? '') === 'tickets' ? 'active' : '' }}" href="{{ route('employee.tickets.index') }}" title="Tiket"><svg class="icon"><use href="#icon-ticket"></use></svg><span>Tiket</span></a>
                    <a class="side-link {{ ($activeMenu ?? '') === 'chat' ? 'active' : '' }}" href="{{ route('employee.chat') }}" title="Chat" data-chat-nav-link>
                        <svg class="icon"><use href="#icon-chat"></use></svg>
                        @if ($unreadChatNotifications)
                            <b class="chat-unread-dot" aria-label="Chat belum dibaca"></b>
                        @endif
                        <span>Chat</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <a class="side-link {{ ($activeMenu ?? '') === 'profile' ? 'active' : '' }}" href="{{ route('employee.profile') }}" title="Profil"><svg class="icon"><use href="#icon-profile"></use></svg><span>Profil</span></a>
                <a class="side-link {{ ($activeMenu ?? '') === 'guide' ? 'active' : '' }}" href="{{ route('employee.guide') }}" title="Panduan"><svg class="icon"><use href="#icon-help"></use></svg><span>Panduan</span></a>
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
                        <h1>{{ $pageTitle ?? 'Dashboard / Overview' }}</h1>
                        <span>{{ auth()->user()->roleLabel() }}</span>
                    </div>
                </div>
                <div class="topbar-right">
                    @include('partials.notification-dropdown')
                    <a class="user-chip text-decoration-none text-reset" href="{{ route('employee.profile') }}" title="Profil">
                        <div class="avatar" data-has-photo="{{ auth()->user()->profile_photo_url ? 'true' : 'false' }}">
                            @include('partials.profile-avatar', ['user' => auth()->user()])
                        </div>
                        <div class="d-none d-lg-block">
                            <div class="fw-bold">{{ auth()->user()->name }}</div>
                            <div class="small text-muted">{{ auth()->user()->hotel_unit ?? 'Waringin Hospitality' }}</div>
                        </div>
                    </a>
                </div>
            </header>

            <div class="employee-canvas">
                @if (session('status'))
                    <div class="app-toast js-toast" role="status">
                        <button class="toast-close" type="button" aria-label="Tutup" data-toast-close>&times;</button>
                        <div class="toast-heading">
                            <svg class="icon"><use href="#icon-bell"></use></svg>
                            <strong>{{ session('toast_title', session('status')) }}</strong>
                        </div>
                        <span>{{ session('toast_subtitle', now()->format('d - m - Y H:i')) }}</span>
                        @if (session('toast_body'))
                            <p>{{ session('toast_body') }}</p>
                        @endif
                    </div>
                @endif

                @if ($errors->any())
                    <div class="profile-alert error js-flash">{{ $errors->first() }}</div>
                @endif

                @yield('content')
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

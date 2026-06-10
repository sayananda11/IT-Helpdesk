@php
    $topbarNotifications = $topbarNotifications
        ?? auth()->user()->helpdeskNotifications()->where('type', '!=', 'chat')->whereDate('created_at', today())->latest()->take(8)->get();
    $notificationCount = $unreadNotifications
        ?? auth()->user()->helpdeskNotifications()->where('type', '!=', 'chat')->whereDate('created_at', today())->whereNull('read_at')->count();
    $notificationReadRoute = in_array(auth()->user()?->role, ['support', 'manager'], true)
        ? route((auth()->user()->role === 'manager' ? 'manager' : 'support').'.notifications.read')
        : route('employee.notifications.read');
@endphp

<div class="notification-wrapper">
    <button class="btn btn-light icon-btn position-relative" type="button" aria-label="Notifikasi" title="Notifikasi" data-notification-toggle data-read-url="{{ $notificationReadRoute }}">
        <svg class="icon"><use href="#icon-bell"></use></svg>
        @if ($notificationCount > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger notification-badge">{{ $notificationCount }}</span>
        @endif
    </button>

    <div class="notification-panel" data-notification-panel hidden>
        <div class="notification-panel-title">Notifikasi Hari Ini</div>
        @forelse ($topbarNotifications as $notification)
            <div class="notification-item">
                <strong>{{ $notification->title }}</strong>
                <p>{{ $notification->body }}</p>
                <span>{{ $notification->created_at?->format('d - m - Y H:i') }}</span>
            </div>
        @empty
            <div class="notification-empty">Belum ada notifikasi.</div>
        @endforelse
    </div>
</div>

@extends('layouts.employee', ['pageTitle' => 'Chat', 'activeMenu' => 'chat'])

@section('content')
    <section class="employee-chat-page">
        <div class="support-page-header employee-feature-header">
            <div>
                <h2>Chat IT Support</h2>
                <p>Koordinasi penanganan tiket proses dengan IT Support yang bertugas.</p>
            </div>
        </div>

        <div class="chat-shell" data-chat-realtime data-chat-user-id="{{ auth()->id() }}" data-chat-mode="ticket" data-chat-contact-id="{{ $selectedSupport?->id }}" data-chat-ticket="{{ $selectedTicket?->ticket_code }}" data-chat-read-url="{{ route('employee.notifications.chat.read') }}">
            <aside class="chat-list">
                <a class="chat-back" href="{{ route('employee.tickets.index') }}"><svg class="icon"><use href="#icon-back"></use></svg></a>
                @forelse ($supportUsers as $support)
                    <a class="chat-person {{ $selectedSupport?->id === $support->id ? 'active' : '' }}" href="{{ route('employee.chat', ['support_id' => $support->id]) }}">
                        <div class="mini-avatar">@include('partials.profile-avatar', ['user' => $support, 'fallback' => 'icon'])</div>
                        <strong>{{ $support->name }}</strong>
                    </a>
                @empty
                    <div class="chat-person">
                        <div class="mini-avatar"><svg class="icon"><use href="#icon-profile"></use></svg></div>
                        <strong>Belum ada IT Support</strong>
                    </div>
                @endforelse
            </aside>

            <div class="chat-room">
                <header>
                    <div class="mini-avatar">@include('partials.profile-avatar', ['user' => $selectedSupport, 'fallback' => 'icon'])</div>
                    <strong>{{ $selectedSupport?->name ?? 'IT Support' }}</strong>
                    @if ($selectedTicket)
                        <span>#{{ $selectedTicket->ticket_code }} - {{ $selectedTicket->report }} @if ($selectedTicket->status === 'selesai')<b class="chat-ticket-complete">Selesai</b>@endif</span>
                    @elseif (! $selectedTicket)
                        <span>Tidak ada tiket proses</span>
                    @endif
                </header>
                <div class="chat-messages" data-chat-focus-ticket="{{ request('ticket', '') }}">
                    @php($lastTicketId = null)
                    @forelse ($messages as $message)
                        @if ($lastTicketId !== $message->ticket_id)
                            <div class="chat-ticket-marker" id="ticket-chat-{{ $message->ticket?->ticket_code }}">
                                #{{ $message->ticket?->ticket_code }} - {{ $message->ticket?->report }}
                                @if ($message->ticket?->status === 'selesai')<b class="chat-ticket-complete">Selesai</b>@endif
                                <span>{{ $message->ticket?->reported_at?->format('d - m - Y') }}</span>
                            </div>
                            @php($lastTicketId = $message->ticket_id)
                        @endif
                        <div class="bubble {{ $message->sender_id === auth()->id() ? 'right' : 'left' }}">
                            {{ $message->message }}
                            <time>{{ $message->created_at?->format('H:i') }}</time>
                        </div>
                    @empty
                        <div class="chat-empty">Belum ada riwayat chat dengan IT Support ini.</div>
                    @endforelse
                </div>
                <form class="chat-input" method="POST" action="{{ route('employee.chat.store') }}">
                    @csrf
                    <input type="hidden" name="ticket_code" value="{{ $selectedTicket?->ticket_code }}">
                    <input type="hidden" name="support_id" value="{{ $selectedSupport?->id }}">
                    <input type="text" name="message" placeholder="{{ $canChat ? 'Ketik...' : 'Chat aktif hanya untuk tiket proses' }}" @disabled(! $canChat) required>
                    <button type="submit" aria-label="Kirim pesan" @disabled(! $canChat)><svg class="icon"><use href="#icon-send"></use></svg></button>
                </form>
            </div>
        </div>
    </section>
@endsection

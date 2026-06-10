@extends('layouts.support', ['pageTitle' => auth()->user()?->role === 'manager' ? 'Chat' : 'Chat Kepada Karyawan', 'activeMenu' => 'chat'])

@section('content')
    @php($isManager = auth()->user()?->role === 'manager')
    @php($chatMode = $chatMode ?? 'employee')
    @php($activePerson = $chatMode === 'support' ? ($selectedSupport ?? null) : ($selectedEmployee ?? null))
    @php($canSend = $chatMode === 'support' ? (bool) $activePerson : ($canSendTicketMessage ?? false))
    <section class="chat-shell support-chat-shell" data-chat-realtime data-chat-user-id="{{ auth()->id() }}" data-chat-mode="{{ $chatMode === 'support' ? 'support' : 'ticket' }}" data-chat-contact-id="{{ $activePerson?->id }}" data-chat-ticket="{{ $selectedTicket?->ticket_code }}" data-chat-read-url="{{ route($routePrefix.'.notifications.chat.read') }}">
        <aside class="chat-list">
            <a class="chat-back" href="{{ route($routePrefix.'.tickets.index') }}"><svg class="icon"><use href="#icon-back"></use></svg></a>
            <div class="manager-chat-tabs">
                <a class="{{ $chatMode === 'support' ? 'active' : '' }}" href="{{ route($routePrefix.'.chat', ['mode' => 'support']) }}">{{ $isManager ? 'IT Support' : 'Internal IT' }}</a>
                <a class="{{ $chatMode === 'employee' ? 'active' : '' }}" href="{{ route($routePrefix.'.chat', ['mode' => 'employee']) }}">Tiket</a>
            </div>

            @if ($chatMode === 'support')
                @forelse (($supportUsers ?? collect()) as $support)
                    <a class="chat-person {{ ($selectedSupport ?? null)?->id === $support->id ? 'active' : '' }}" href="{{ route($routePrefix.'.chat', ['mode' => 'support', 'contact_id' => $support->id]) }}">
                        <div class="mini-avatar">@include('partials.profile-avatar', ['user' => $support, 'fallback' => 'icon'])</div>
                        <strong>{{ $support->name }}</strong>
                    </a>
                @empty
                    <div class="chat-person">
                        <div class="mini-avatar"><svg class="icon"><use href="#icon-profile"></use></svg></div>
                        <strong>Belum ada IT Support</strong>
                    </div>
                @endforelse
            @else
                @forelse ($employees as $employee)
                    <a class="chat-person {{ $selectedEmployee?->id === $employee->id ? 'active' : '' }}" href="{{ route($routePrefix.'.chat', $isManager ? ['mode' => 'employee', 'employee_id' => $employee->id] : ['employee_id' => $employee->id]) }}">
                        <div class="mini-avatar">@include('partials.profile-avatar', ['user' => $employee, 'fallback' => 'icon'])</div>
                        <strong>{{ $employee->name }}</strong>
                    </a>
                @empty
                    <div class="chat-person">
                        <div class="mini-avatar"><svg class="icon"><use href="#icon-profile"></use></svg></div>
                        <strong>Belum ada karyawan</strong>
                    </div>
                @endforelse
            @endif
        </aside>

        <div class="chat-room">
            <header>
                <div class="mini-avatar">@include('partials.profile-avatar', ['user' => $activePerson, 'fallback' => 'icon'])</div>
                <strong>{{ $activePerson?->name ?? ($chatMode === 'support' ? 'IT Support' : 'Karyawan') }}</strong>
                @if ($chatMode !== 'support' && $selectedTicket)
                    <span>#{{ $selectedTicket->ticket_code }} - {{ $selectedTicket->report }} @if ($selectedTicket->status === 'selesai')<b class="chat-ticket-complete">Selesai</b>@endif</span>
                @elseif ($chatMode !== 'support' && ! $selectedTicket)
                    <span>{{ $isManager ? 'Pilih karyawan yang memiliki tiket' : 'Tidak ada tiket proses' }}</span>
                @endif
            </header>

            <div class="chat-messages" data-chat-focus-ticket="{{ request('ticket', '') }}">
                @php($lastTicketId = null)
                @php($lastMessageDate = null)
                @forelse ($messages as $message)
                    @php($messageDate = $message->created_at?->format('Y-m-d'))
                    @if ($chatMode === 'support' && $messageDate && $lastMessageDate !== $messageDate)
                        <div class="chat-date-marker">{{ $message->created_at?->format('d - m - Y') }}</div>
                        @php($lastMessageDate = $messageDate)
                    @endif
                    @if ($message->ticket_id && $lastTicketId !== $message->ticket_id)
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
                    <div class="chat-empty">Belum ada riwayat chat dengan {{ $chatMode === 'support' ? 'IT Support' : 'karyawan' }} ini.</div>
                @endforelse
            </div>

            <form class="chat-input" method="POST" action="{{ route($routePrefix.'.chat.store') }}">
                @csrf
                <input type="hidden" name="contact_type" value="{{ $chatMode }}">
                <input type="hidden" name="contact_id" value="{{ ($selectedSupport ?? null)?->id }}">
                <input type="hidden" name="ticket" value="{{ $selectedTicket?->ticket_code }}">
                <input type="hidden" name="employee_id" value="{{ $selectedEmployee?->id }}">
                <input type="text" name="message" placeholder="{{ $canSend ? 'Ketik...' : ($selectedTicket ? 'Riwayat chat hanya dapat dilihat' : 'Pilih tiket terlebih dahulu') }}" @disabled(! $canSend)>
                <button type="submit" aria-label="Kirim pesan" @disabled(! $canSend)><svg class="icon"><use href="#icon-send"></use></svg></button>
            </form>
        </div>
    </section>
@endsection

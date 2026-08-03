<?php

namespace App\Http\Controllers;

use App\Events\ChatMessageCreated;
use App\Models\HelpdeskNotification;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TicketReportCategory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function tickets(Request $request): View
    {
        $this->authorizeEmployee();
        Ticket::markOverdueTickets();

        $sort = $request->query('sort', 'newest') === 'oldest' ? 'oldest' : 'newest';
        $filters = [
            'ticket_code' => $request->query('ticket_code', ''),
            'staff' => $request->query('staff', ''),
            'hotel' => $request->query('hotel', ''),
            'department' => $request->query('department', ''),
            'report' => $request->query('report', ''),
            'date' => $request->query('date', ''),
            'time' => $request->query('time', ''),
            'status' => in_array($request->query('status', ''), ['baru', 'proses', 'konfirmasi', 'selesai', 'overdue', 'batal'], true)
                ? $request->query('status', '')
                : '',
        ];
        $user = $request->user();

        $tickets = $user->tickets()
            ->with('assignee')
            ->when($filters['ticket_code'], fn ($query, string $value) => $query->where('ticket_code', 'like', "%{$value}%"))
            ->when($filters['staff'], fn ($query, string $value) => $query->whereHas('reporter', fn ($reporterQuery) => $reporterQuery->whereProfileNameLike($value)))
            ->when($filters['hotel'], fn ($query, string $value) => $query->whereHotelName("%{$value}%", 'like'))
            ->when($filters['department'], fn ($query, string $value) => $query->where('department', 'like', "%{$value}%"))
            ->when($filters['report'], fn ($query, string $value) => $query->where('report', 'like', "%{$value}%"))
            ->when($filters['date'], fn ($query, string $value) => $query->whereDate('reported_at', $value))
            ->when($filters['time'], fn ($query, string $value) => $query->whereTime('reported_at', 'like', "{$value}%"))
            ->when($filters['status'], fn ($query, string $value) => $query->where('status', $value))
            ->orderByTicketRecency($sort === 'oldest' ? 'asc' : 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('employee.tickets.index', [
            'tickets' => $tickets,
            'sort' => $sort,
            'filters' => $filters,
        ]);
    }

    public function createTicket(): View
    {
        $this->authorizeEmployee();

        return view('employee.tickets.create', [
            'reportCategories' => TicketReportCategory::options(),
        ]);
    }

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

        $this->notify($request->user(), $ticket, 'ticket_created', 'Tiket berhasil dibuat', "Tiket #{$ticket->ticket_code} telah dibuat dan masuk ke antrian IT Support.");
        $this->notifyTicketQueue($request->user(), $ticket);

        return redirect()
            ->route('employee.tickets.index')
            ->with('status', 'Tiket berhasil dibuat.')
            ->with('toast_title', "Tiket #{$ticket->ticket_code} Dibuat - {$ticket->report}")
            ->with('toast_subtitle', $ticket->reported_at->format('d - m - Y H:i'))
            ->with('toast_body', $ticket->description);
    }

    public function ticketDetail(Ticket $ticket): View
    {
        $this->authorizeEmployee();
        Ticket::markOverdueTickets();
        $ticket->refresh();
        $this->authorizeTicket($ticket);

        return view('employee.tickets.show', [
            'ticket' => $ticket->load(['reporter', 'assignee', 'progressNotes.user']),
        ]);
    }

    public function ticketAction(Ticket $ticket): View
    {
        $this->authorizeEmployee();
        $this->authorizeTicket($ticket);

        return view('employee.tickets.action', [
            'ticket' => $ticket->load(['reporter', 'assignee']),
        ]);
    }

    public function cancelTicket(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeEmployee();
        $this->authorizeTicket($ticket);

        $ticket->update([
            'status' => 'batal',
        ]);

        $this->notify(auth()->user(), $ticket, 'ticket_cancelled', 'Tiket dibatalkan', "Tiket #{$ticket->ticket_code} telah dibatalkan.");
        if ($ticket->assignee && $ticket->assignee->id !== $request->user()->id) {
            $this->notify($ticket->assignee, $ticket, 'ticket_cancelled', 'Tiket dibatalkan pembuat', "Tiket #{$ticket->ticket_code} dibatalkan oleh {$request->user()->name}.");
        }

        return redirect()
            ->route('employee.tickets.action', $ticket)
            ->with('status', "Tiket #{$ticket->ticket_code} berhasil dibatalkan.");
    }

    public function confirmTicket(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeEmployee();
        $this->authorizeTicket($ticket);

        if ($ticket->status !== 'konfirmasi') {
            return redirect()
                ->route('employee.tickets.action', $ticket)
                ->withErrors(['status' => 'Tiket belum berada pada status Konfirmasi.']);
        }

        $ticket->update([
            'status' => 'selesai',
            'confirmed_at' => now(),
            'resolved_at' => $ticket->resolved_at ?? now(),
        ]);

        $this->notify(auth()->user(), $ticket, 'ticket_confirmed', 'Tiket selesai', "Tiket #{$ticket->ticket_code} telah dikonfirmasi selesai.");
        if ($ticket->assignee && $ticket->assignee->id !== $request->user()->id) {
            $this->notify($ticket->assignee, $ticket, 'ticket_confirmed', 'Tiket dikonfirmasi selesai', "Tiket #{$ticket->ticket_code} telah dikonfirmasi selesai oleh {$request->user()->name}.");
        }

        return redirect()
            ->route('employee.tickets.action', $ticket)
            ->with('status', "Tiket #{$ticket->ticket_code} berhasil dikonfirmasi selesai.");
    }

    public function togglePin(Ticket $ticket): RedirectResponse
    {
        $this->authorizeEmployee();
        $this->authorizeTicket($ticket);

        $ticket->update([
            'is_pinned' => ! $ticket->is_pinned,
        ]);

        $message = $ticket->is_pinned ? 'Tiket berhasil dipin.' : 'Pin tiket berhasil dilepas.';

        return back()->with('status', $message);
    }

    public function chat(Request $request): View
    {
        $this->authorizeEmployee();
        Ticket::markOverdueTickets();

        $user = $request->user();
        $supportUsers = User::query()
            ->where('role', 'support')
            ->get()
            ->sortBy('name')
            ->values();

        $selectedSupport = $supportUsers->firstWhere('id', (int) $request->query('support_id')) ?? $supportUsers->first();
        $selectedTicket = $user->tickets()
            ->with('assignee')
            ->when($selectedSupport, fn ($query) => $query->where('assigned_to', $selectedSupport->id))
            ->when($request->query('ticket'), fn ($query, string $ticket) => $query->where('ticket_code', $ticket))
            ->when(! $request->query('ticket'), fn ($query) => $query->whereIn('status', ['proses', 'overdue'])->latest('reported_at'))
            ->first();

        $messages = collect();

        if ($selectedSupport) {
            $messages = TicketMessage::query()
                ->with(['sender', 'receiver', 'ticket'])
                ->whereHas('ticket', fn ($query) => $query->where('user_id', $user->id))
                ->where(function ($query) use ($user, $selectedSupport) {
                    $query
                        ->where(function ($subQuery) use ($user, $selectedSupport) {
                            $subQuery
                                ->where('sender_id', $user->id)
                                ->where('receiver_id', $selectedSupport->id);
                        })
                        ->orWhere(function ($subQuery) use ($user, $selectedSupport) {
                            $subQuery
                                ->where('sender_id', $selectedSupport->id)
                                ->where('receiver_id', $user->id);
                        });
                })
                ->oldest()
                ->get();
        }

        $user->helpdeskNotifications()
            ->where('type', 'chat')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('employee.chat', [
            'supportUsers' => $supportUsers,
            'selectedSupport' => $selectedSupport,
            'selectedTicket' => $selectedTicket,
            'messages' => $messages,
            'canChat' => in_array($selectedTicket?->status, ['proses', 'overdue'], true),
        ]);
    }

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

        if (! in_array($ticket->status, ['proses', 'overdue'], true)) {
            return redirect()
                ->route('employee.chat', ['ticket' => $ticket->ticket_code, 'support_id' => $validated['support_id']])
                ->withErrors(['message' => 'Chat hanya dapat digunakan saat tiket berstatus Proses.']);
        }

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

    public function readNotifications(Request $request): Response
    {
        $this->authorizeEmployee();

        $request->user()
            ->helpdeskNotifications()
            ->whereDate('created_at', today())
            ->where('type', '!=', 'chat')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function readChatNotifications(Request $request): Response
    {
        $this->authorizeEmployee();

        $validated = $request->validate([
            'ticket' => ['nullable', 'exists:tickets,ticket_code'],
        ]);

        $request->user()
            ->helpdeskNotifications()
            ->where('type', 'chat')
            ->when($validated['ticket'] ?? null, fn ($query, string $ticketCode) => $query
                ->whereHas('ticket', fn ($ticketQuery) => $ticketQuery->where('ticket_code', $ticketCode)))
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function profile(): View
    {
        $this->authorizeEmployee();

        return view('employee.profile', [
            'user' => auth()->user(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $this->authorizeEmployee();

        $user = $request->user();
        $hasProfilePhoto = $request->hasFile('profile_photo');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'department' => ['nullable', 'string', 'max:255'],
            'hotel_unit' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        } else {
            $validated['password'] = Hash::make($validated['password']);
        }

        if ($hasProfilePhoto) {
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $validated['profile_photo_path'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        unset($validated['profile_photo']);

        $user->update($validated);

        $redirect = redirect()->route('employee.profile');

        if (! $hasProfilePhoto) {
            $redirect->with('status', 'Profil berhasil diperbarui.');
        }

        return $redirect->with('profile_photo_updated', $hasProfilePhoto);
    }

    public function guide(): View
    {
        $this->authorizeEmployee();

        return view('employee.guide');
    }

    private function nextTicketCode(): string
    {
        return Ticket::nextCode();
    }

    private function authorizeTicket(Ticket $ticket): void
    {
        abort_unless($ticket->user_id === auth()->id(), 403);
    }

    private function notify(User $user, Ticket $ticket, string $type, string $title, string $body): void
    {
        HelpdeskNotification::create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
        ]);
    }

    private function notifyTicketQueue(User $creator, Ticket $ticket): void
    {
        User::query()
            ->whereIn('role', ['support', 'manager'])
            ->whereKeyNot($creator->id)
            ->each(fn (User $user) => $this->notify(
                $user,
                $ticket,
                'ticket_created',
                'Tiket baru masuk',
                "Tiket #{$ticket->ticket_code} dibuat oleh {$creator->name}.",
            ));
    }

    private function notifyChat(User $sender, User $recipient, Ticket $ticket, string $body): void
    {
        HelpdeskNotification::create([
            'user_id' => $recipient->id,
            'ticket_id' => $ticket->id,
            'type' => 'chat',
            'title' => "Chat baru dari {$sender->name}",
            'body' => $body,
        ]);
    }

    private function authorizeEmployee(): void
    {
        abort_unless(auth()->user()?->role === 'employee', 403);
    }
}

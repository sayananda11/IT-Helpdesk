<?php

namespace App\Http\Controllers;

use App\Events\ChatMessageCreated;
use App\Models\AccessPoint;
use App\Models\DailyReport;
use App\Models\DeviceInventory;
use App\Models\Employee;
use App\Models\HelpdeskNotification;
use App\Models\Hotel;
use App\Models\ItManager;
use App\Models\ItSupport;
use App\Models\MaintenanceRecord;
use App\Models\ReportActivity;
use App\Models\Sparepart;
use App\Models\SparepartHistory;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TicketProgressNote;
use App\Models\TicketReportCategory;
use App\Models\TicketSparepartUsage;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupportController extends Controller
{
    public function tickets(Request $request): View
    {
        $this->authorizeSupport();
        Ticket::markOverdueTickets();

        $sort = $request->query('sort', 'newest') === 'oldest' ? 'oldest' : 'newest';
        $search = $request->query('search', '');
        $filters = [
            'ticket_code' => $request->query('ticket_code', ''),
            'staff' => $request->query('staff', ''),
            'hotel' => $request->query('hotel', ''),
            'department' => $request->query('department', ''),
            'report' => $request->query('report', ''),
            'date' => $request->query('date', ''),
            'time' => $request->query('time', ''),
            'status' => $request->query('status', ''),
        ];

        $tickets = Ticket::query()
            ->with('reporter')
            ->with('assignee')
            ->when($search, function ($query, string $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('ticket_code', 'like', "%{$search}%")
                        ->orWhere('report', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhereHas('hotelRecord', fn ($hotelQuery) => $hotelQuery->where('name', 'like', "%{$search}%"));
                });
            })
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

        return view('support.tickets.index', [
            'tickets' => $tickets,
            'sort' => $sort,
            'search' => $search,
            'filters' => $filters,
            'supports' => User::query()->where('role', 'support')->get()->sortBy('name')->values(),
        ]);
    }

    public function createTicket(): View
    {
        $this->authorizeSupport();

        return view('support.tickets.create', [
            'hotels' => $this->hotels(),
            'reportCategories' => TicketReportCategory::options(),
        ]);
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $this->authorizeSupport();

        $validated = $request->validate([
            'report' => ['required', 'string', 'max:255'],
            'hotel' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'reported_at' => ['required', 'date'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $validated['reported_at'] = Carbon::parse($validated['reported_at'])
            ->setTimeFrom(now());

        $ticket = Ticket::create($validated + [
            'ticket_code' => $this->nextTicketCode(),
            'user_id' => $request->user()->id,
            'assigned_to' => null,
            'status' => 'baru',
        ]);

        $this->notifyTicketQueue($request->user(), $ticket);

        return redirect()
            ->route($this->routeName('tickets.show'), $ticket)
            ->with('status', "Tiket #{$ticket->ticket_code} berhasil dibuat.");
    }

    public function ticketDetail(Ticket $ticket): View
    {
        $this->authorizeTicketVisibility($ticket);
        Ticket::markOverdueTickets();
        $ticket->refresh();

        return view('support.tickets.show', [
            'ticket' => $ticket->load(['reporter', 'assignee', 'progressNotes.user']),
            'reportCategories' => TicketReportCategory::options(),
        ]);
    }

    public function ticketAction(Ticket $ticket): View
    {
        $this->authorizeTicketHandler($ticket);

        return view('support.tickets.action', [
            'ticket' => $ticket->load(['reporter', 'assignee', 'progressNotes']),
            'hotels' => $this->hotels(),
            'reportCategories' => TicketReportCategory::options(),
            'spareparts' => Sparepart::query()->orderByHotelName()->orderBy('name')->get(),
        ]);
    }

    public function togglePin(Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicketVisibility($ticket);

        $ticket->update([
            'is_pinned' => ! $ticket->is_pinned,
        ]);

        return back()->with('status', $ticket->is_pinned ? 'Tiket berhasil dipin.' : 'Pin tiket berhasil dilepas.');
    }

    public function plotTicket(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($request->user()?->role === 'manager', 403);

        if ($ticket->assigned_to || ! in_array($ticket->status, ['baru', 'overdue'], true)) {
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
            'status' => $ticket->status === 'baru' ? 'proses' : $ticket->status,
            'processed_at' => $ticket->processed_at ?? now(),
        ]);

        $message = $validated['note'] ?: 'Segera dikerjakan.';
        $this->notify($support, $ticket, 'ticket_assigned', 'Plotting tiket baru', "Tiket #{$ticket->ticket_code} diplot kepada Anda. {$message}");
        if ($ticket->reporter && $ticket->reporter->id !== $request->user()->id) {
            $this->notify($ticket->reporter, $ticket, 'ticket_processed', 'Tiket mulai diproses', "Tiket #{$ticket->ticket_code} diplot kepada {$support->name} dan mulai diproses.");
        }

        return redirect()
            ->route($this->routeName('tickets.index'))
            ->with('status', "Tiket #{$ticket->ticket_code} berhasil diplot ke {$support->name}.");
    }

    public function cancelTicket(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicketHandler($ticket);
        abort_if($ticket->status === 'baru', 403);

        $validated = $request->validate([
            'action_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $ticket->update([
            'status' => 'batal',
            'action_note' => $validated['action_note'] ?? null,
        ]);

        if ($ticket->reporter && $ticket->reporter->id !== $request->user()->id) {
            $this->notify($ticket->reporter, $ticket, 'ticket_cancelled', 'Tiket dibatalkan petugas', "Tiket #{$ticket->ticket_code} dibatalkan oleh {$request->user()->name}.");
        }

        return redirect()
            ->route($this->routeName('tickets.action'), $ticket)
            ->with('status', "Tiket #{$ticket->ticket_code} berhasil dibatalkan.");
    }

    public function confirmTicket(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicketHandler($ticket);

        $validated = $request->validate([
            'spareparts' => ['nullable', 'array'],
            'spareparts.*' => ['nullable', 'integer', 'min:0'],
            'action_note' => ['nullable', 'string', 'max:2000'],
        ]);

        if (in_array($ticket->status, ['baru', 'overdue'], true) && ! $ticket->assigned_to) {
            $ticket->update([
                'assigned_to' => $request->user()->id,
                'status' => 'proses',
                'processed_at' => $ticket->processed_at ?? now(),
            ]);

            if ($ticket->reporter && $ticket->reporter->id !== $request->user()->id) {
                $this->notify($ticket->reporter, $ticket, 'ticket_processed', 'Tiket mulai diproses', "Tiket #{$ticket->ticket_code} mulai diproses oleh {$request->user()->name}.");
            }

            return redirect()
                ->route($this->routeName('tickets.action'), $ticket)
                ->with('status', "Tiket #{$ticket->ticket_code} masuk proses.");
        }

        if ($ticket->status === 'konfirmasi') {
            abort_unless($this->canConfirmInternalTicket($ticket, $request->user()), 403);

            $ticket->update([
                'status' => 'selesai',
                'confirmed_at' => now(),
                'resolved_at' => $ticket->resolved_at ?? now(),
            ]);

            if ($ticket->assignee && $ticket->assignee->id !== $request->user()->id) {
                $this->notify($ticket->assignee, $ticket, 'ticket_confirmed', 'Tiket dikonfirmasi selesai', "Tiket #{$ticket->ticket_code} telah dikonfirmasi selesai oleh {$request->user()->name}.");
            }

            return redirect()
                ->route($this->routeName('tickets.action'), $ticket)
                ->with('status', "Tiket #{$ticket->ticket_code} berhasil dikonfirmasi selesai.");
        }

        abort_unless(in_array($ticket->status, ['proses', 'overdue'], true), 403);

        $this->consumeTicketSpareparts($ticket, $validated['spareparts'] ?? []);

        $ticket->update([
            'status' => 'konfirmasi',
            'action_note' => $validated['action_note'] ?? $ticket->action_note,
            'processed_at' => $ticket->processed_at ?? now(),
            'resolved_at' => now(),
        ]);

        if ($ticket->reporter && $ticket->reporter->id !== $request->user()->id) {
            $this->notify($ticket->reporter, $ticket, 'ticket_confirmation', 'Tiket menunggu konfirmasi', "Tiket #{$ticket->ticket_code} telah ditangani dan menunggu konfirmasi Anda.");
        }

        return redirect()
            ->route($this->routeName('tickets.action'), $ticket)
            ->with('status', $ticket->user_id === $request->user()->id
                ? "Tiket #{$ticket->ticket_code} siap dikonfirmasi selesai."
                : "Tiket #{$ticket->ticket_code} dikirim untuk konfirmasi pembuat tiket.");
    }

    public function storeTicketProgressNote(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeSupport();
        abort_unless(in_array($ticket->status, ['proses', 'overdue'], true), 403);
        abort_unless($request->user()->role === 'manager' || $ticket->assigned_to === $request->user()->id, 403);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ]);

        TicketProgressNote::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'note' => trim($validated['note']),
        ]);

        if ($ticket->reporter && $ticket->reporter->id !== $request->user()->id) {
            $this->notify($ticket->reporter, $ticket, 'ticket_progress_note', 'Update proses tiket', "Tiket #{$ticket->ticket_code} mendapat keterangan proses baru dari {$request->user()->name}.");
        }

        return back()->with('status', 'Keterangan proses tiket berhasil disimpan.');
    }

    public function updateTicketReportPriority(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'report' => ['required', 'string', 'max:255', Rule::in(TicketReportCategory::options()->pluck('name')->all())],
            'priority_override' => ['required', Rule::in(array_keys(Ticket::PRIORITIES))],
        ]);

        $ticket->update([
            'report' => $validated['report'],
            'priority_override' => $validated['priority_override'],
        ]);

        return back()->with('status', 'Laporan dan prioritas tiket berhasil diperbarui.');
    }

    public function storeTicketReportCategory(Request $request): RedirectResponse
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('ticket_report_categories', 'name')],
            'priority' => ['required', Rule::in(array_keys(Ticket::PRIORITIES))],
        ]);

        TicketReportCategory::create([
            'name' => trim($validated['name']),
            'priority' => $validated['priority'],
        ]);

        return back()->with('status', 'Pilihan laporan tiket berhasil ditambahkan.');
    }

    public function maintenance(): View
    {
        $this->authorizeSupport();

        return view('support.maintenance', [
            'hotels' => $this->hotels(),
            'devices' => DeviceInventory::query()->orderByHotelName()->orderBy('department')->orderBy('staff')->get(),
            'spareparts' => Sparepart::query()->orderByHotelName()->orderBy('name')->get(),
        ]);
    }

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
            'model' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(DeviceInventory::STATUSES)],
            'monitor' => ['nullable', 'string', 'max:255'],
            'keyboard' => ['nullable', 'string', 'max:255'],
            'mouse' => ['nullable', 'string', 'max:255'],
            'printer' => ['nullable', 'string', 'max:255'],
            'ups' => ['nullable', 'string', 'max:255'],
            'spec' => ['nullable', 'string'],
            'remarks' => ['nullable', 'string'],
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
                'monitor' => $validated['monitor'] ?? null,
                'keyboard' => $validated['keyboard'] ?? null,
                'mouse' => $validated['mouse'] ?? null,
                'printer' => $validated['printer'] ?? null,
                'ups' => $validated['ups'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
            ]);
        }

        foreach (($validated['spareparts'] ?? []) as $sparepartId => $quantity) {
            $quantity = (int) $quantity;
            if ($quantity < 1) {
                continue;
            }

            $sparepart = Sparepart::find($sparepartId);
            if (! $sparepart) {
                continue;
            }

            $record->spareparts()->attach($sparepart->id, ['quantity' => $quantity]);
            $before = "{$sparepart->stock} {$sparepart->unit}";
            $sparepart->update(['stock' => max(0, $sparepart->stock - $quantity)]);
            $this->recordSparepartHistory($sparepart, 'Dipakai Maintenance', $before, "{$sparepart->stock} {$sparepart->unit}");
        }

        return redirect()
            ->route($this->routeName('maintenance'))
            ->with('status', 'Maintenance perangkat berhasil disimpan.');
    }

    public function reports(): View
    {
        $this->authorizeSupport();
        $sort = request('sort', 'newest') === 'oldest' ? 'oldest' : 'newest';
        $search = request('search', '');
        $filters = [
            'date' => request('date', ''),
            'staff' => request('staff', ''),
            'hotel' => request('hotel', ''),
            'activity' => request('activity', ''),
            'status' => request('status', ''),
            'created' => request('created', ''),
        ];

        return view('support.reports', [
            'reports' => tap($this->filteredReports(request(), $filters, $sort)->paginate(10)->withQueryString(), function ($reports) {
                $reports->getCollection()->transform(fn (DailyReport $report) => $this->reportRow($report));
            }),
            'sort' => $sort,
            'search' => $search,
            'filters' => $filters,
            'hotels' => $this->hotels(),
            'months' => $this->monthNames(),
            'years' => range((int) now()->subYears(5)->format('Y'), (int) now()->format('Y')),
        ]);
    }

    public function createReport(): View
    {
        $this->authorizeSupport();

        return view('support.reports.form', [
            'mode' => 'create',
            'title' => 'Buat Report',
            'report' => $this->blankReport(),
            'activities' => $this->reportActivities(),
            'hotels' => $this->hotels(),
        ]);
    }

    public function storeReport(Request $request): RedirectResponse
    {
        $this->authorizeSupport();

        $report = DailyReport::create($this->reportPayload($request) + [
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route($this->routeName('reports'))
            ->with('status', 'Report harian berhasil dibuat.');
    }

    public function storeReportActivity(Request $request): RedirectResponse
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('report_activities', 'name')],
        ]);

        ReportActivity::create([
            'name' => trim($validated['name']),
        ]);

        return back()->with('status', 'Daftar kegiatan report berhasil ditambahkan.');
    }

    public function showReport(int $report): View
    {
        $this->authorizeSupport();

        $dailyReport = DailyReport::with('user')->findOrFail($report);

        return view('support.reports.form', [
            'mode' => 'show',
            'title' => 'Lihat Report',
            'report' => $this->reportRow($dailyReport),
            'activities' => $this->reportActivities(),
            'hotels' => $this->hotelOptions($dailyReport->hotel),
        ]);
    }

    public function editReport(int $report): View
    {
        $this->authorizeSupport();

        $dailyReport = DailyReport::findOrFail($report);

        return view('support.reports.form', [
            'mode' => 'edit',
            'title' => 'Edit Report',
            'report' => $this->reportRow($dailyReport),
            'activities' => $this->reportActivities(),
            'hotels' => $this->hotelOptions($dailyReport->hotel),
        ]);
    }

    public function updateReport(Request $request, int $report): RedirectResponse
    {
        $this->authorizeSupport();

        $dailyReport = DailyReport::findOrFail($report);
        $dailyReport->update($this->reportPayload($request, $dailyReport));

        return redirect()
            ->route($this->routeName('reports.show'), $dailyReport)
            ->with('status', 'Report harian berhasil diperbarui.');
    }

    public function destroyReport(int $report): RedirectResponse
    {
        $this->authorizeSupport();

        DailyReport::findOrFail($report)->delete();

        return redirect()
            ->route($this->routeName('reports'))
            ->with('status', 'Report harian berhasil dihapus.');
    }

    public function exportReportsExcel(Request $request): StreamedResponse
    {
        $this->authorizeSupport();

        $sort = $request->query('sort', 'newest') === 'oldest' ? 'oldest' : 'newest';
        $filters = [
            'date' => $request->query('date', ''),
            'staff' => $request->query('staff', ''),
            'hotel' => $request->query('hotel', ''),
            'activity' => $request->query('activity', ''),
            'status' => $request->query('status', ''),
            'created' => $request->query('created', ''),
        ];
        $reports = $this->filteredReports($request, $filters, $sort)->get();
        $fileName = 'report-kerja-'.now()->format('Ymd-His').'.xls';

        return response()->streamDownload(function () use ($reports) {
            echo '<table border="1">';
            echo '<thead><tr>';
            foreach (['NO', 'TANGGAL', 'REPORT KERJA', 'KETERANGAN', 'HOTEL', 'DEPARTMENT', 'STATUS', 'DIBUAT OLEH'] as $heading) {
                echo '<th>'.e($heading).'</th>';
            }
            echo '</tr></thead><tbody>';
            foreach ($reports as $index => $report) {
                echo '<tr>';
                foreach ([
                    $index + 1,
                    $report->work_date?->format('d - m - Y'),
                    $report->activity,
                    $report->description,
                    $report->hotel,
                    $report->department,
                    $report->status,
                    $report->user?->name ?? '-',
                ] as $value) {
                    echo '<td>'.e((string) $value).'</td>';
                }
                echo '</tr>';
            }
            echo '</tbody></table>';
        }, $fileName, ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    }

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

    public function devices(): View
    {
        $this->authorizeSupport();
        $sort = request('sort', 'newest') === 'oldest' ? 'oldest' : 'newest';
        $search = request('search', '');
        $filters = [
            'staff' => request('staff', ''),
            'department' => request('department', ''),
            'hotel' => request('hotel', ''),
            'device' => request('device', ''),
            'type' => request('type', ''),
            'status' => request('status', ''),
        ];

        return view('support.devices', [
            'devices' => tap($this->filteredDevices($filters, $sort, $search)->paginate(10)->withQueryString(), function ($devices) {
                $devices->getCollection()->transform(fn (DeviceInventory $device) => $this->deviceRow($device));
            }),
            'sort' => $sort,
            'search' => $search,
            'filters' => $filters,
        ]);
    }

    public function createDevice(): View
    {
        $this->authorizeSupport();

        return view('support.devices.form', [
            'mode' => 'create',
            'title' => 'Tambah Perangkat',
            'device' => $this->blankDevice(),
            'hotels' => $this->hotels(),
        ]);
    }

    public function storeDevice(Request $request): RedirectResponse
    {
        $this->authorizeSupport();

        $device = DeviceInventory::create($this->devicePayload($request));

        return redirect()
            ->route($this->routeName('devices.show'), $device)
            ->with('status', 'Perangkat berhasil ditambahkan.');
    }

    public function showDevice(int $device): View
    {
        $this->authorizeSupport();
        $inventory = DeviceInventory::findOrFail($device);

        return view('support.devices.form', [
            'mode' => 'show',
            'title' => 'Detail Perangkat',
            'device' => $this->deviceRow($inventory),
            'hotels' => $this->hotelOptions($inventory->hotel),
        ]);
    }

    public function editDevice(int $device): View
    {
        $this->authorizeSupport();
        $inventory = DeviceInventory::findOrFail($device);

        return view('support.devices.form', [
            'mode' => 'edit',
            'title' => 'Edit Perangkat',
            'device' => $this->deviceRow($inventory),
            'hotels' => $this->hotelOptions($inventory->hotel),
        ]);
    }

    public function updateDevice(Request $request, int $device): RedirectResponse
    {
        $this->authorizeSupport();

        $inventory = DeviceInventory::findOrFail($device);
        $inventory->update($this->devicePayload($request));

        return redirect()
            ->route($this->routeName('devices.show'), $inventory)
            ->with('status', 'Perangkat berhasil diperbarui.');
    }

    public function destroyDevice(int $device): RedirectResponse
    {
        $this->authorizeSupport();

        DeviceInventory::findOrFail($device)->delete();

        return redirect()
            ->route($this->routeName('devices'))
            ->with('status', 'Perangkat berhasil dihapus.');
    }

    public function spareparts(): View
    {
        $this->authorizeSupport();

        return view('support.spareparts', [
            'hotels' => $this->hotels(),
            'spareparts' => Sparepart::query()
                ->selectRaw('name, unit, sum(stock) as stock')
                ->groupBy('name', 'unit')
                ->orderBy('name')
                ->get()
                ->map(fn ($sparepart) => [
                    'name' => $sparepart->name,
                    'stock' => (int) $sparepart->stock,
                    'unit' => $sparepart->unit,
                ]),
        ]);
    }

    public function hotelSpareparts(string $hotel): View
    {
        $this->authorizeSupport();
        $hotelName = $this->hotelFromSlug($hotel);

        return view('support.spareparts.hotel', [
            'hotel' => $hotelName,
            'spareparts' => Sparepart::whereHotelName($hotelName)->orderBy('name')->get()->map(fn (Sparepart $sparepart) => $this->sparepartRow($sparepart)),
            'histories' => SparepartHistory::with('user')
                ->whereHotelName($hotelName)
                ->latest()
                ->get()
                ->map(fn (SparepartHistory $history) => $this->sparepartHistoryRow($history)),
        ]);
    }

    public function createSparepart(string $hotel): View
    {
        $this->authorizeSupport();
        $hotelName = $this->hotelFromSlug($hotel);

        return view('support.spareparts.form', [
            'mode' => 'create',
            'title' => 'Tambah Sparepart',
            'hotel' => $hotelName,
            'sparepart' => $this->blankSparepart(),
        ]);
    }

    public function storeSparepart(Request $request, string $hotel): RedirectResponse
    {
        $this->authorizeSupport();

        $hotelName = $this->hotelFromSlug($hotel);
        $sparepart = Sparepart::create($this->sparepartPayload($request) + ['hotel' => $hotelName]);
        $this->recordSparepartHistory($sparepart, 'Penambahan', '-', $this->sparepartSnapshot($sparepart));

        return redirect()
            ->route($this->routeName('spareparts.hotel'), Str::slug($hotelName))
            ->with('status', 'Sparepart berhasil ditambahkan.');
    }

    public function editSparepart(string $hotel, int $sparepart): View
    {
        $this->authorizeSupport();
        $hotelName = $this->hotelFromSlug($hotel);
        $part = Sparepart::whereHotelName($hotelName)->findOrFail($sparepart);

        return view('support.spareparts.form', [
            'mode' => 'edit',
            'title' => 'Edit Sparepart',
            'hotel' => $hotelName,
            'sparepart' => $this->sparepartRow($part),
        ]);
    }

    public function updateSparepart(Request $request, string $hotel, int $sparepart): RedirectResponse
    {
        $this->authorizeSupport();

        $hotelName = $this->hotelFromSlug($hotel);
        $part = Sparepart::whereHotelName($hotelName)->findOrFail($sparepart);
        $before = $this->sparepartSnapshot($part);
        $part->update($this->sparepartPayload($request));
        $this->recordSparepartHistory($part, 'Edit', $before, $this->sparepartSnapshot($part));

        return redirect()
            ->route($this->routeName('spareparts.hotel'), Str::slug($hotelName))
            ->with('status', 'Sparepart berhasil diperbarui.');
    }

    public function destroySparepart(string $hotel, int $sparepart): RedirectResponse
    {
        $this->authorizeSupport();

        $hotelName = $this->hotelFromSlug($hotel);
        $part = Sparepart::whereHotelName($hotelName)->findOrFail($sparepart);
        $before = $this->sparepartSnapshot($part);
        $this->recordSparepartHistory($part, 'Hapus', $before, '-');
        $part->delete();

        return redirect()
            ->route($this->routeName('spareparts.hotel'), Str::slug($hotelName))
            ->with('status', 'Sparepart berhasil dihapus.');
    }

    public function chat(Request $request): View
    {
        $this->authorizeSupport();
        Ticket::markOverdueTickets();

        $user = $request->user();
        $isManager = $user->role === 'manager';
        $chatMode = $request->query('mode') === 'support' || ($isManager && ! $request->has('mode'))
            ? 'support'
            : 'employee';
        $supportUsers = User::query()
            ->whereKeyNot($user->id)
            ->when(
                $isManager,
                fn ($query) => $query->where('role', 'support'),
                fn ($query) => $query->whereIn('role', ['support', 'manager']),
            )
            ->get()
            ->sortBy(fn (User $contact) => $contact->role.'|'.$contact->name)
            ->values();
        $employees = User::query()
            ->whereIn('role', $isManager ? ['employee'] : ['employee', 'manager'])
            ->whereKeyNot($user->id)
            ->whereHas('tickets', fn ($query) => $query
                ->when(! $isManager, fn ($ticketQuery) => $ticketQuery->where('assigned_to', $user->id)))
            ->get()
            ->sortBy('name')
            ->values();
        $selectedSupport = $supportUsers->firstWhere('id', (int) ($request->query('contact_id') ?: $request->query('support_id')))
            ?? $supportUsers->first();
        $selectedEmployee = $employees->firstWhere('id', (int) $request->query('employee_id')) ?? $employees->first();
        $selectedTicket = null;
        $messages = collect();

        if ($chatMode === 'support' && $selectedSupport) {
            $messages = $this->conversationMessages($user, $selectedSupport);
        }

        if ($chatMode === 'employee' && $selectedEmployee) {
            $selectedTicket = Ticket::query()
                ->where('user_id', $selectedEmployee->id)
                ->when(! $isManager, fn ($query) => $query->where('assigned_to', $user->id))
                ->when($request->query('ticket'), fn ($query, string $ticket) => $query->where('ticket_code', $ticket))
                ->when(! $request->query('ticket'), fn ($query) => $query
                    ->orderByRaw("CASE WHEN status IN ('proses', 'overdue') THEN 0 ELSE 1 END")
                    ->latest('reported_at'))
                ->with('reporter')
                ->first();

            if ($selectedTicket) {
                $messages = $this->conversationMessages($user, $selectedEmployee, $selectedTicket);
            }
        }

        $user->helpdeskNotifications()
            ->where('type', 'chat')
            ->when($chatMode === 'support', fn ($query) => $query->whereNull('ticket_id'))
            ->when($chatMode === 'employee' && $selectedTicket, fn ($query) => $query->where('ticket_id', $selectedTicket->id))
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('support.chat', [
            'employees' => $employees,
            'supportUsers' => $supportUsers,
            'selectedEmployee' => $selectedEmployee,
            'selectedSupport' => $selectedSupport,
            'selectedTicket' => $selectedTicket,
            'messages' => $messages,
            'chatMode' => $chatMode,
            'canSendTicketMessage' => $selectedTicket
                && in_array($selectedTicket->status, ['proses', 'overdue'], true)
                && ($isManager || $selectedTicket->assigned_to === $user->id),
        ]);
    }

    public function storeMessage(Request $request): RedirectResponse
    {
        $this->authorizeSupport();

        if ($request->input('contact_type') === 'support') {
            $validated = $request->validate([
                'contact_id' => ['required', 'exists:users,id'],
                'message' => ['required', 'string', 'max:1000'],
            ]);
            $contact = User::query()
                ->whereKeyNot($request->user()->id)
                ->when(
                    $request->user()->role === 'manager',
                    fn ($query) => $query->where('role', 'support'),
                    fn ($query) => $query->whereIn('role', ['support', 'manager']),
                )
                ->findOrFail($validated['contact_id']);

            $message = TicketMessage::create([
                'ticket_id' => null,
                'sender_id' => $request->user()->id,
                'receiver_id' => $contact->id,
                'message' => $validated['message'],
            ]);

            $this->notifyChat($request->user(), $contact, null, $message->message);
            ChatMessageCreated::dispatch($message);

            return redirect()
                ->route($this->routeName('chat'), ['mode' => 'support', 'contact_id' => $contact->id]);
        }

        $validated = $request->validate([
            'ticket' => ['required', 'exists:tickets,ticket_code'],
            'employee_id' => ['required', 'exists:users,id'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $ticket = Ticket::where('ticket_code', $validated['ticket'])->firstOrFail();
        abort_unless(in_array($ticket->status, ['proses', 'overdue'], true), 403);
        abort_unless($request->user()->role === 'manager' || $ticket->assigned_to === $request->user()->id, 403);
        $employee = User::whereIn('role', ['employee', 'manager'])->findOrFail($validated['employee_id']);
        abort_unless($ticket->user_id === $employee->id, 403);
        abort_if($employee->id === $request->user()->id, 403);

        $message = TicketMessage::create([
            'ticket_id' => $ticket->id,
            'sender_id' => $request->user()->id,
            'receiver_id' => $employee->id,
            'message' => $validated['message'],
        ]);

        $this->notifyChat($request->user(), $employee, $ticket, $message->message);
        ChatMessageCreated::dispatch($message);

        return redirect()
            ->route($this->routeName('chat'), ['mode' => 'employee', 'ticket' => $ticket->ticket_code, 'employee_id' => $employee->id]);
    }

    public function accessPoints(): View
    {
        $this->authorizeSupport();

        $hotel = request('hotel', 'all');
        $search = request('search', '');
        $sort = request('sort', 'newest') === 'oldest' ? 'oldest' : 'newest';
        $accessPoints = AccessPoint::query()
            ->when($hotel !== 'all', fn ($query) => $query->whereHotelName($hotel))
            ->when($search, fn ($query, string $value) => $query->where(function ($searchQuery) use ($value) {
                $searchQuery
                    ->where('name', 'like', "%{$value}%")
                    ->orWhereHas('hotelRecord', fn ($hotelQuery) => $hotelQuery->where('name', 'like', "%{$value}%"))
                    ->orWhere('mac_address', 'like', "%{$value}%")
                    ->orWhere('brand', 'like', "%{$value}%")
                    ->orWhere('type', 'like', "%{$value}%")
                    ->orWhere('position', 'like', "%{$value}%");
            }))
            ->when($sort === 'newest', fn ($query) => $query->latest())
            ->when($sort === 'oldest', fn ($query) => $query->oldest())
            ->orderBy('id', $sort === 'oldest' ? 'asc' : 'desc')
            ->paginate(25)
            ->withQueryString();

        $accessPoints->getCollection()->transform(fn (AccessPoint $accessPoint) => $this->accessPointRow($accessPoint));

        return view('support.access-points', [
            'accessPoints' => $accessPoints,
            'hotels' => $this->hotels(),
            'selectedHotel' => $hotel,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function createAccessPoint(): View
    {
        $this->authorizeSupport();

        return view('support.access-points.form', [
            'mode' => 'create',
            'title' => 'Tambah Access Point',
            'accessPoint' => $this->blankAccessPoint(),
            'hotels' => $this->hotels(),
        ]);
    }

    public function storeAccessPoint(Request $request): RedirectResponse
    {
        $this->authorizeSupport();

        $accessPoint = AccessPoint::create($this->accessPointPayload($request));

        return redirect()
            ->route($this->routeName('access-points.show'), $accessPoint)
            ->with('status', 'Access point berhasil ditambahkan.');
    }

    public function showAccessPoint(int $accessPoint): View
    {
        $this->authorizeSupport();
        $ap = AccessPoint::findOrFail($accessPoint);

        return view('support.access-points.form', [
            'mode' => 'show',
            'title' => 'Detail Access Point',
            'accessPoint' => $this->accessPointRow($ap),
            'hotels' => $this->hotelOptions($ap->hotel),
        ]);
    }

    public function editAccessPoint(int $accessPoint): View
    {
        $this->authorizeSupport();
        $ap = AccessPoint::findOrFail($accessPoint);

        return view('support.access-points.form', [
            'mode' => 'edit',
            'title' => 'Edit Access Point',
            'accessPoint' => $this->accessPointRow($ap),
            'hotels' => $this->hotelOptions($ap->hotel),
        ]);
    }

    public function updateAccessPoint(Request $request, int $accessPoint): RedirectResponse
    {
        $this->authorizeSupport();

        $ap = AccessPoint::findOrFail($accessPoint);
        $ap->update($this->accessPointPayload($request));

        return redirect()
            ->route($this->routeName('access-points.show'), $ap)
            ->with('status', 'Access point berhasil diperbarui.');
    }

    public function destroyAccessPoint(int $accessPoint): RedirectResponse
    {
        $this->authorizeSupport();

        AccessPoint::findOrFail($accessPoint)->delete();

        return redirect()
            ->route($this->routeName('access-points'))
            ->with('status', 'Access point berhasil dihapus.');
    }

    public function hotelsManager(): View
    {
        $this->authorizeManager();

        $hotels = Hotel::query()
            ->orderBy('name')
            ->paginate(10);

        return view('support.hotels', [
            'hotels' => $hotels,
        ]);
    }

    public function createHotel(): View
    {
        $this->authorizeManager();

        return view('support.hotels.form', [
            'mode' => 'create',
            'title' => 'Tambah Hotel',
            'hotel' => $this->blankHotel(),
        ]);
    }

    public function storeHotel(Request $request): RedirectResponse
    {
        $this->authorizeManager();

        Hotel::create($this->hotelPayload($request));

        return redirect()
            ->route('manager.hotels')
            ->with('status', 'Hotel berhasil ditambahkan.');
    }

    public function editHotel(Hotel $hotel): View
    {
        $this->authorizeManager();

        return view('support.hotels.form', [
            'mode' => 'edit',
            'title' => 'Edit Hotel',
            'hotel' => $this->hotelRow($hotel),
        ]);
    }

    public function updateHotel(Request $request, Hotel $hotel): RedirectResponse
    {
        $this->authorizeManager();

        $hotel->update($this->hotelPayload($request, $hotel));

        return redirect()
            ->route('manager.hotels')
            ->with('status', 'Hotel berhasil diperbarui.');
    }

    public function destroyHotel(Hotel $hotel): RedirectResponse
    {
        $this->authorizeManager();

        if ($this->hotelUsageCount($hotel->name) > 0) {
            return redirect()
                ->route('manager.hotels')
                ->withErrors(['hotel' => 'Hotel masih dipakai di data lain. Nonaktifkan hotel jika tidak ingin muncul di pilihan baru.']);
        }

        $hotel->delete();

        return redirect()
            ->route('manager.hotels')
            ->with('status', 'Hotel berhasil dihapus.');
    }

    public function accounts(Request $request): View
    {
        $this->authorizeManager();

        $hotel = $request->query('hotel', 'all');
        $role = in_array($request->query('role', 'all'), ['all', 'employee', 'support'], true)
            ? $request->query('role', 'all')
            : 'all';
        if ($role === 'support') {
            $hotel = 'all';
        }
        $search = $request->query('search', '');

        $users = User::query()
            ->leftJoin('employees', 'employees.user_id', '=', 'users.id')
            ->leftJoin('it_supports', 'it_supports.user_id', '=', 'users.id')
            ->leftJoin('hotels as employee_hotels', 'employee_hotels.id', '=', 'employees.hotel_id')
            ->leftJoin('hotels as support_hotels', 'support_hotels.id', '=', 'it_supports.hotel_id')
            ->select('users.*')
            ->with(['employee', 'itSupport'])
            ->whereIn('users.role', ['employee', 'support'])
            ->when($hotel !== 'all', fn ($query) => $query->where('employee_hotels.name', $hotel))
            ->when($role !== 'all', fn ($query) => $query->where('users.role', $role))
            ->when($search, fn ($query, string $value) => $query->where(function ($searchQuery) use ($value) {
                $searchQuery
                    ->where('employees.name', 'like', "%{$value}%")
                    ->orWhere('it_supports.name', 'like', "%{$value}%")
                    ->orWhere('employees.department', 'like', "%{$value}%")
                    ->orWhere('it_supports.department', 'like', "%{$value}%")
                    ->orWhere('employee_hotels.name', 'like', "%{$value}%")
                    ->orWhere('support_hotels.name', 'like', "%{$value}%")
                    ->orWhere('users.email', 'like', "%{$value}%");
            }))
            ->orderByRaw("COALESCE(employee_hotels.name, support_hotels.name, '')")
            ->orderByRaw("COALESCE(employees.department, it_supports.department, '')")
            ->orderByRaw("COALESCE(employees.name, it_supports.name, '')")
            ->paginate(10)
            ->withQueryString();

        return view('support.accounts', [
            'users' => $users,
            'hotels' => $this->accountHotels(),
            'selectedHotel' => $hotel,
            'selectedRole' => $role,
            'search' => $search,
        ]);
    }

    public function createAccount(): View
    {
        $this->authorizeManager();

        return view('support.accounts.form', [
            'mode' => 'create',
            'title' => 'Tambah Pengguna',
            'account' => $this->blankAccount(),
            'hotels' => $this->accountHotels(),
        ]);
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $this->authorizeManager();

        User::create($this->accountPayload($request, null, true));

        return redirect()
            ->route('manager.accounts')
            ->with('status', 'Pengguna berhasil ditambahkan.');
    }

    public function showAccount(User $user): View
    {
        $this->authorizeManager();
        $this->authorizeManagedAccount($user);

        return view('support.accounts.form', [
            'mode' => 'show',
            'title' => 'Detail Pengguna',
            'account' => $this->accountRow($user),
            'hotels' => $this->accountHotels(),
        ]);
    }

    public function editAccount(User $user): View
    {
        $this->authorizeManager();
        $this->authorizeManagedAccount($user);

        return view('support.accounts.form', [
            'mode' => 'edit',
            'title' => 'Edit Pengguna',
            'account' => $this->accountRow($user),
            'hotels' => $this->accountHotels(),
        ]);
    }

    public function updateAccount(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManager();
        $this->authorizeManagedAccount($user);

        $user->update($this->accountPayload($request, $user));

        return redirect()
            ->route('manager.accounts.show', $user)
            ->with('status', 'Pengguna berhasil diperbarui.');
    }

    public function destroyAccount(User $user): RedirectResponse
    {
        $this->authorizeManager();
        $this->authorizeManagedAccount($user);

        if ($user->is(auth()->user())) {
            return redirect()
                ->route('manager.accounts')
                ->withErrors(['user' => 'Akun yang sedang digunakan tidak dapat dihapus.']);
        }

        $user->delete();

        return redirect()
            ->route('manager.accounts')
            ->with('status', 'Pengguna berhasil dihapus.');
    }

    public function profile(): View
    {
        $this->authorizeSupport();

        return view('support.profile', [
            'user' => auth()->user(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $this->authorizeSupport();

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

        $redirect = redirect()->route($this->routeName('profile'));

        if (! $hasProfilePhoto) {
            $redirect->with('status', auth()->user()?->role === 'manager' ? 'Profil IT Manager berhasil diperbarui.' : 'Profil IT Support berhasil diperbarui.');
        }

        return $redirect->with('profile_photo_updated', $hasProfilePhoto);
    }

    public function guide(): View
    {
        $this->authorizeSupport();

        return view('support.guide');
    }

    public function readNotifications(Request $request): Response
    {
        $this->authorizeSupport();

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
        $this->authorizeSupport();

        $validated = $request->validate([
            'ticket' => ['nullable', 'exists:tickets,ticket_code'],
            'mode' => ['nullable', Rule::in(['support', 'ticket'])],
        ]);

        $request->user()
            ->helpdeskNotifications()
            ->where('type', 'chat')
            ->when(($validated['mode'] ?? null) === 'support', fn ($query) => $query->whereNull('ticket_id'))
            ->when($validated['ticket'] ?? null, fn ($query, string $ticketCode) => $query
                ->whereHas('ticket', fn ($ticketQuery) => $ticketQuery->where('ticket_code', $ticketCode)))
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->noContent();
    }

    private function authorizeSupport(): void
    {
        abort_unless(in_array(auth()->user()?->role, ['support', 'manager'], true), 403);
    }

    private function authorizeManager(): void
    {
        abort_unless(auth()->user()?->role === 'manager', 403);
    }

    private function authorizeManagedAccount(User $user): void
    {
        abort_unless(in_array($user->role, ['employee', 'support'], true), 404);
    }

    private function authorizeTicketVisibility(Ticket $ticket): void
    {
        $this->authorizeSupport();
    }

    private function authorizeTicketHandler(Ticket $ticket): void
    {
        $this->authorizeSupport();

        abort_unless(
            (in_array($ticket->status, ['baru', 'overdue'], true) && $ticket->assigned_to === null)
                || $ticket->assigned_to === auth()->id()
                || $this->canConfirmInternalTicket($ticket, auth()->user())
                || in_array($ticket->status, ['batal', 'selesai'], true),
            403,
        );
    }

    private function canConfirmInternalTicket(Ticket $ticket, ?User $user): bool
    {
        return $user
            && in_array($user->role, ['support', 'manager'], true)
            && $ticket->status === 'konfirmasi'
            && $ticket->user_id === $user->id;
    }

    private function conversationMessages(User $user, User $contact, ?Ticket $ticket = null)
    {
        return TicketMessage::query()
            ->with(['sender', 'receiver', 'ticket'])
            ->when($ticket, fn ($query) => $query->where('ticket_id', $ticket->id), fn ($query) => $query->whereNull('ticket_id'))
            ->where(function ($query) use ($user, $contact) {
                $query
                    ->where(function ($subQuery) use ($user, $contact) {
                        $subQuery
                            ->where('sender_id', $user->id)
                            ->where('receiver_id', $contact->id);
                    })
                    ->orWhere(function ($subQuery) use ($user, $contact) {
                        $subQuery
                            ->where('sender_id', $contact->id)
                            ->where('receiver_id', $user->id);
                    });
            })
            ->oldest()
            ->get();
    }

    private function routePrefix(): string
    {
        return auth()->user()?->role === 'manager' ? 'manager' : 'support';
    }

    private function routeName(string $name): string
    {
        return $this->routePrefix().'.'.$name;
    }

    private function hotels(): array
    {
        if (! Schema::hasTable('hotels')) {
            return $this->defaultHotels();
        }

        $hotels = Hotel::query()
            ->active()
            ->orderBy('name')
            ->pluck('name')
            ->all();

        return $hotels ?: $this->defaultHotels();
    }

    private function allHotelNames(): array
    {
        if (! Schema::hasTable('hotels')) {
            return $this->defaultHotels();
        }

        $hotels = Hotel::query()
            ->orderBy('name')
            ->pluck('name')
            ->all();

        return $hotels ?: $this->defaultHotels();
    }

    private function hotelOptions(?string $current = null): array
    {
        return collect($this->hotels())
            ->when($current, fn ($hotels) => $hotels->push($current))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private function defaultHotels(): array
    {
        return [
            'Hotel 88 Embong Malang',
            'Hotel 88 Embong Kenongo',
            'Hotel 88 Kedungsari',
            'Hotel Luminor Jemursari',
            'Hotel Luminor Sidoarjo',
        ];
    }

    private function hotelFromSlug(string $hotel): string
    {
        return collect($this->allHotelNames())
            ->first(fn (string $name) => Str::slug($name) === $hotel) ?? Str::title(str_replace('-', ' ', $hotel));
    }

    private function nextTicketCode(): string
    {
        return Ticket::nextCode();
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

    private function notifyChat(User $sender, User $recipient, ?Ticket $ticket, string $body): void
    {
        HelpdeskNotification::create([
            'user_id' => $recipient->id,
            'ticket_id' => $ticket?->id,
            'type' => 'chat',
            'title' => "Chat baru dari {$sender->name}",
            'body' => $body,
        ]);
    }

    private function monthNames(): array
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }

    private function monthlyManagementWorkbookXml(string $hotel, Carbon $period): string
    {
        return $this->monthlyManagementWorkbook($hotel, $period, 'xml');
    }

    private function monthlyManagementWorkbookXlsx(string $hotel, Carbon $period): string
    {
        return $this->monthlyManagementWorkbook($hotel, $period, 'xlsx');
    }

    private function monthlyManagementWorkbook(string $hotel, Carbon $period, string $format): string
    {
        $dailyReports = DailyReport::query()
            ->with('user')
            ->whereHotelName($hotel)
            ->whereYear('work_date', $period->year)
            ->whereMonth('work_date', $period->month)
            ->orderBy('work_date')
            ->orderBy('id')
            ->get();

        $completedTickets = Ticket::query()
            ->with(['reporter', 'assignee'])
            ->whereHotelName($hotel)
            ->whereIn('status', ['konfirmasi', 'selesai'])
            ->where(function ($query) use ($period) {
                $query
                    ->whereBetween('resolved_at', [$period->copy()->startOfMonth(), $period->copy()->endOfMonth()])
                    ->orWhereBetween('confirmed_at', [$period->copy()->startOfMonth(), $period->copy()->endOfMonth()]);
            })
            ->orderByRaw('COALESCE(confirmed_at, resolved_at)')
            ->orderBy('id')
            ->get();

        $devices = DeviceInventory::query()
            ->whereHotelName($hotel)
            ->orderBy('department')
            ->orderBy('staff')
            ->get();

        $accessPoints = AccessPoint::query()
            ->whereHotelName($hotel)
            ->orderBy('name')
            ->get();

        $periodLabel = Str::upper($this->monthNames()[$period->month].' '.$period->year);
        $hotelLabel = Str::upper($hotel);

        $reportRows = $this->monthlyWorkReportRows($dailyReports, $completedTickets, $hotelLabel, $periodLabel);
        $deviceRows = $this->monthlyDeviceRows($devices, $hotel, $hotelLabel, $periodLabel);
        $accessPointRows = $this->monthlyAccessPointRows($accessPoints, $hotel, $hotelLabel, $periodLabel);

        $sheets = [
            [
                'name' => 'REPORT KERJA',
                'widths' => $this->excelColumnWidths($reportRows, [
                    0 => ['min' => 36, 'max' => 42],
                    1 => ['min' => 128, 'max' => 152],
                    2 => ['min' => 120, 'max' => 190],
                    3 => ['min' => 135, 'max' => 220],
                ]),
                'rows' => $reportRows,
            ],
            [
                'name' => 'INVENTORY PC LAPTOP',
                'widths' => $this->excelColumnWidths($deviceRows, [
                    0 => ['min' => 36, 'max' => 42],
                    1 => ['min' => 118, 'max' => 165],
                    2 => ['min' => 85, 'max' => 135],
                    3 => ['min' => 80, 'max' => 115],
                    4 => ['min' => 180, 'max' => 275],
                    5 => ['min' => 72, 'max' => 110],
                    6 => ['min' => 72, 'max' => 110],
                    7 => ['min' => 72, 'max' => 110],
                    8 => ['min' => 82, 'max' => 135],
                    9 => ['min' => 60, 'max' => 90],
                    10 => ['min' => 100, 'max' => 180],
                ]),
                'rows' => $deviceRows,
            ],
            [
                'name' => 'INVENTORY WIFI',
                'widths' => $this->excelColumnWidths($accessPointRows, [
                    0 => ['min' => 36, 'max' => 42],
                    1 => ['min' => 90, 'max' => 150],
                    2 => ['min' => 105, 'max' => 180],
                    3 => ['min' => 120, 'max' => 145],
                    4 => ['min' => 100, 'max' => 125],
                    5 => ['min' => 110, 'max' => 150],
                    6 => ['min' => 120, 'max' => 180],
                ]),
                'rows' => $accessPointRows,
            ],
        ];

        return $format === 'xlsx'
            ? $this->excelXlsxWorkbook($sheets)
            : $this->excelXmlWorkbook($sheets);
    }

    private function monthlyWorkReportRows($reports, $completedTickets, string $hotelLabel, string $periodLabel): array
    {
        $rows = [
            [['value' => "REPORT KERJA UNIT {$hotelLabel} - {$periodLabel}", 'style' => 'Title', 'mergeAcross' => 3]],
            $this->excelHeaderRow(['NO', 'TANGGAL', 'REPORT KERJA', 'KETERANGAN']),
        ];

        $workItems = collect($reports)
            ->map(fn (DailyReport $report) => [
                'date' => $report->work_date,
                'activity' => $report->activity,
                'description' => $report->description,
                'sort' => $report->work_date?->timestamp ?? 0,
            ])
            ->merge($completedTickets->map(function (Ticket $ticket) {
                $finishedAt = $ticket->confirmed_at ?? $ticket->resolved_at;
                $staff = $ticket->reporter?->name ? 'PELAPOR: '.$ticket->reporter->name : null;
                $pic = $ticket->assignee?->name ? 'PIC: '.$ticket->assignee->name : null;
                $status = 'STATUS: '.$ticket->statusLabel();
                $actionNote = $ticket->action_note ? 'KETERANGAN PENYELESAIAN: '.$ticket->action_note : null;
                $notes = collect([$ticket->description, $actionNote, $staff, $pic, $status])->filter()->implode(' | ');

                return [
                    'date' => $finishedAt,
                    'activity' => 'PENYELESAIAN TIKET '.$ticket->ticket_code.' - '.($ticket->report ?? '-'),
                    'description' => $notes,
                    'sort' => $finishedAt?->timestamp ?? 0,
                ];
            }))
            ->sortBy([
                ['sort', 'asc'],
                ['activity', 'asc'],
            ])
            ->values();

        if ($workItems->isEmpty()) {
            $rows[] = [1, '-', 'BELUM ADA DATA REPORT', '-'];

            return $rows;
        }

        foreach ($workItems as $index => $item) {
            $rows[] = [
                $index + 1,
                $this->indonesianReportDate($item['date']),
                Str::upper($item['activity'] ?? '-'),
                Str::upper($item['description'] ?? '-'),
            ];
        }

        return $rows;
    }

    private function monthlyDeviceRows($devices, string $hotel, string $hotelLabel, string $periodLabel): array
    {
        $rows = [
            [['value' => 'INVENTORY PERANGKAT KOMPUTER & LAPTOP', 'style' => 'Title', 'mergeAcross' => 10]],
            [['value' => "UNIT {$hotelLabel}", 'style' => 'Subtitle', 'mergeAcross' => 10]],
            [['value' => "PERIODE {$periodLabel}", 'style' => 'Subtitle', 'mergeAcross' => 10]],
        ];

        if ($devices->isEmpty()) {
            $rows[] = $this->excelHeaderRow(['NO', 'DEPARTMENT', 'STAFF', 'PERANGKAT', 'CPU SPESIFIKASI', 'MONITOR', 'KEYBOARD', 'MOUSE', 'PRINTER', 'UPS', 'REMARKS']);
            $rows[] = [1, '-', '-', '-', 'BELUM ADA DATA INVENTORY', '-', '-', '-', '-', '-', '-'];
            $rows = array_merge($rows, $this->managementSignatureRows(11, $hotel));

            return $rows;
        }

        $devices
            ->groupBy(fn (DeviceInventory $device) => Str::upper($this->excelValue($device->department)))
            ->sortKeys()
            ->each(function ($departmentDevices, string $department) use (&$rows) {
                $rows[] = [];
                $rows[] = [['value' => "DEPARTMENT {$department}", 'style' => 'DepartmentHeaderNoLeft', 'mergeAcross' => 10]];
                $rows[] = $this->excelHeaderRow(['NO', 'DEPARTMENT', 'STAFF', 'PERANGKAT', 'CPU SPESIFIKASI', 'MONITOR', 'KEYBOARD', 'MOUSE', 'PRINTER', 'UPS', 'REMARKS']);

                foreach ($departmentDevices->values() as $index => $device) {
                    $rows[] = [
                        $index + 1,
                        Str::upper($device->department ?? '-'),
                        Str::upper($device->staff ?? '-'),
                        Str::upper($device->type ?: ($device->device_type ?? '-')),
                        Str::upper($device->spec ?? $device->model ?? '-'),
                        Str::upper($this->excelValue($device->monitor)),
                        Str::upper($this->excelValue($device->keyboard)),
                        Str::upper($this->excelValue($device->mouse)),
                        Str::upper($this->excelValue($device->printer)),
                        Str::upper($this->excelValue($device->ups)),
                        Str::upper($this->excelValue($device->remarks)),
                    ];
                }
            });

        return array_merge($rows, $this->managementSignatureRows(11, $hotel));
    }

    private function monthlyAccessPointRows($accessPoints, string $hotel, string $hotelLabel, string $periodLabel): array
    {
        $rows = [
            [['value' => 'INVENTORY ACCESS POINT', 'style' => 'Title', 'mergeAcross' => 6]],
            [['value' => "UNIT {$hotelLabel}", 'style' => 'Subtitle', 'mergeAcross' => 6]],
            [['value' => "PERIODE {$periodLabel}", 'style' => 'Subtitle', 'mergeAcross' => 6]],
        ];

        if ($accessPoints->isEmpty()) {
            $rows[] = $this->excelHeaderRow(['NO', 'NAME', 'POSITION', 'MAC ADDRESS', 'STATUS', 'PERFORMA', 'MERK & TIPE']);
            $rows[] = [1, 'BELUM ADA DATA ACCESS POINT', '-', '-', '-', '-', '-'];
            $rows = array_merge($rows, $this->managementSignatureRows(7, $hotel));

            return $rows;
        }

        $unifi = $accessPoints->filter(fn (AccessPoint $accessPoint) => $this->accessPointGroup($accessPoint) === 'unifi')->values();
        $switchHubs = $accessPoints->filter(fn (AccessPoint $accessPoint) => $this->accessPointGroup($accessPoint) === 'switch')->values();
        $ruijie = $accessPoints->reject(fn (AccessPoint $accessPoint) => in_array($this->accessPointGroup($accessPoint), ['unifi', 'switch'], true))->values();

        $this->appendAccessPointSection($rows, 'INVENTORY WIFI UNIFI', $unifi, true);
        $this->appendAccessPointSection($rows, 'INVENTORY WIFI RUIJIE', $ruijie, false);
        $this->appendAccessPointSection($rows, 'INVENTORY SWITCH HUB', $switchHubs, false);

        return array_merge($rows, $this->managementSignatureRows(7, $hotel));
    }

    private function appendAccessPointSection(array &$rows, string $title, $accessPoints, bool $usePerformance): void
    {
        $rows[] = [];
        $rows[] = [['value' => $title, 'style' => 'DepartmentHeaderNoLeft', 'mergeAcross' => 6]];
        $rows[] = $this->excelHeaderRow([
            'NO',
            'NAME',
            'POSITION',
            'MAC ADDRESS',
            'STATUS',
            $usePerformance ? 'PERFORMA' : 'TANGGAL PEMBELIAN',
            'MERK & TIPE',
        ]);

        if ($accessPoints->isEmpty()) {
            $rows[] = [1, 'BELUM ADA DATA', '-', '-', '-', '-', '-'];

            return;
        }

        foreach ($accessPoints as $index => $accessPoint) {
            $rows[] = [
                $index + 1,
                Str::upper($accessPoint->name ?? '-'),
                Str::upper($accessPoint->position ?? '-'),
                Str::upper($accessPoint->mac_address ?? '-'),
                Str::upper($accessPoint->status ?? '-'),
                $usePerformance ? Str::upper($this->accessPointPerformanceValue($accessPoint)) : $this->indonesianPurchaseDate($accessPoint->purchase_date),
                Str::upper(trim(($accessPoint->brand ?? '').' '.($accessPoint->type ?? '')) ?: '-'),
            ];
        }
    }

    private function accessPointGroup(AccessPoint $accessPoint): string
    {
        $label = Str::upper(trim(($accessPoint->brand ?? '').' '.($accessPoint->type ?? '').' '.($accessPoint->name ?? '')));

        if (Str::contains($label, ['SWITCH', 'HUB', 'ES205', 'ES209', 'ES226', 'S226'])) {
            return 'switch';
        }

        if (Str::contains($label, ['UNIFI', 'UBIQUITI', 'UAP'])) {
            return 'unifi';
        }

        return 'ruijie';
    }

    private function managementSignatureRows(int $columnCount, string $hotel): array
    {
        $spans = match (true) {
            $columnCount >= 11 => [1, 2, 3, 2, 3],
            $columnCount >= 7 => [2, 2, 1, 2],
            default => [2, 2, 2, 2],
        };

        $signers = $this->managementSigners($hotel);
        $prefix = $columnCount >= 11 ? [''] : [];

        return [
            [],
            $this->signatureRow([...$prefix, 'Dibuat Oleh,', 'Mengetahui,', 'Mengetahui,', 'Mengetahui,'], $spans),
            $this->signatureRow([...$prefix, '', '', '', ''], $spans),
            $this->signatureRow([...$prefix, '', '', '', ''], $spans),
            $this->signatureRow([...$prefix, '', '', '', ''], $spans),
            $this->signatureRow([...$prefix, ...array_fill(0, count($signers), '')], $spans),
            $this->signatureRow([...$prefix, ...array_column($signers, 'title')], $spans),
        ];
    }

    private function managementSigners(string $hotel): array
    {
        $hotelSigners = [
            'Hotel Luminor Sidoarjo' => [
                ['name' => 'Dony Prasetyo', 'title' => 'Chief Engineering'],
                ['name' => 'Safuwan', 'title' => 'Chief Accounting'],
                ['name' => '', 'title' => 'General Manager'],
            ],
            'Hotel Luminor Jemursari' => [
                ['name' => '', 'title' => 'Engineering'],
                ['name' => 'Erma Anindya', 'title' => 'Chief Accounting'],
                ['name' => 'Intan Alice', 'title' => 'General Manager'],
            ],
            'Hotel 88 Kedungsari' => [
                ['name' => 'Andry Agustianto', 'title' => 'Engineering'],
                ['name' => 'Yani Purwanti', 'title' => 'Chief Accounting'],
                ['name' => 'Irma Rositawati', 'title' => 'Hotel Manager'],
            ],
            'Hotel 88 Embong Malang' => [
                ['name' => 'Danu', 'title' => 'Engineering'],
                ['name' => 'Vita Puspita', 'title' => 'Chief Accounting'],
                ['name' => 'Dhe Nia Firdaus', 'title' => 'Hotel Manager'],
            ],
            'Hotel 88 Embong Kenongo' => [
                ['name' => 'Faisal Rahmat', 'title' => 'Engineering'],
                ['name' => 'Yofan Andrian', 'title' => 'Chief Accounting'],
                ['name' => 'Suhadi', 'title' => 'Hotel Manager'],
            ],
        ];

        return [
            ['name' => 'Fardan Fariha', 'title' => 'Cluster IT Manager'],
            ...($hotelSigners[$hotel] ?? [
                ['name' => '', 'title' => 'Engineering'],
                ['name' => '', 'title' => 'Chief Accounting'],
                ['name' => '', 'title' => 'Hotel Manager'],
            ]),
        ];
    }

    private function signatureRow(array $values, array $spans): array
    {
        return collect($values)
            ->map(fn (string $value, int $index) => [
                'value' => $value,
                'style' => 'Signature',
                'mergeAcross' => max(0, ($spans[$index] ?? 1) - 1),
            ])
            ->all();
    }

    private function indonesianReportDate($date): string
    {
        if (! $date) {
            return '-';
        }

        $date = $date instanceof Carbon ? $date : Carbon::parse($date);
        $days = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        return $days[$date->dayOfWeek].', '.$this->monthNames()[$date->month].' '.$date->day.', '.$date->year;
    }

    private function indonesianPurchaseDate(?string $date): string
    {
        $value = $this->excelValue($date);

        if ($value === '-') {
            return '-';
        }

        $normalized = preg_replace('/\s+/', ' ', trim($value));
        $formats = ['d - m - Y', 'd-m-Y', 'd/m/Y', 'Y-m-d'];

        foreach ($formats as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $normalized);
                if ($parsed !== false) {
                    return $parsed->day.' '.$this->monthNames()[$parsed->month].' '.$parsed->year;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return $value;
    }

    private function excelHeaderRow(array $headers): array
    {
        return collect($headers)
            ->map(fn (string $header, int $index) => ['value' => $header, 'style' => $index === 0 ? 'HeaderNoLeft' : 'Header'])
            ->all();
    }

    private function excelColumnWidths(array $rows, array $limits = []): array
    {
        $columnCount = collect($rows)->reduce(function (int $max, array $row) {
            $count = collect($row)->sum(fn ($cell) => is_array($cell) && isset($cell['mergeAcross']) ? ((int) $cell['mergeAcross']) + 1 : 1);

            return max($max, $count);
        }, 0);

        $lengths = array_fill(0, $columnCount, 0);

        foreach ($rows as $row) {
            $column = 0;

            foreach ($row as $cell) {
                $mergeAcross = is_array($cell) && isset($cell['mergeAcross']) ? (int) $cell['mergeAcross'] : 0;

                if ($mergeAcross === 0) {
                    $value = is_array($cell) ? ($cell['value'] ?? '') : $cell;
                    $lines = preg_split('/\R/', (string) $value) ?: [''];
                    $lengths[$column] = max($lengths[$column], ...array_map(fn (string $line) => Str::length($line), $lines));
                }

                $column += $mergeAcross + 1;
            }
        }

        return collect($lengths)
            ->map(function (int $length, int $column) use ($limits) {
                $min = $limits[$column]['min'] ?? 55;
                $max = $limits[$column]['max'] ?? 180;

                return (int) min($max, max($min, ($length * 6) + 18));
            })
            ->all();
    }

    private function excelXlsxWorkbook(array $sheets): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'helpdesk-report-');
        $zip = new \ZipArchive;
        $zip->open($tempPath, \ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', $this->xlsxContentTypes($sheets));
        $zip->addFromString('_rels/.rels', $this->xlsxRootRelationships());
        $zip->addFromString('docProps/app.xml', $this->xlsxAppProperties($sheets));
        $zip->addFromString('docProps/core.xml', $this->xlsxCoreProperties());
        $zip->addFromString('xl/workbook.xml', $this->xlsxWorkbookXml($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->xlsxWorkbookRelationships($sheets));
        $zip->addFromString('xl/styles.xml', $this->xlsxStylesXml());

        foreach ($sheets as $index => $sheet) {
            $zip->addFromString(
                'xl/worksheets/sheet'.($index + 1).'.xml',
                $this->xlsxWorksheetXml($sheet['rows'], $sheet['widths'])
            );
        }

        $zip->close();
        $content = file_get_contents($tempPath) ?: '';
        @unlink($tempPath);

        return $content;
    }

    private function xlsxContentTypes(array $sheets): string
    {
        $worksheetOverrides = collect($sheets)
            ->keys()
            ->map(fn (int $index) => '<Override PartName="/xl/worksheets/sheet'.($index + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>')
            ->implode('');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            .'<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            .$worksheetOverrides
            .'</Types>';
    }

    private function xlsxRootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            .'</Relationships>';
    }

    private function xlsxWorkbookXml(array $sheets): string
    {
        $sheetXml = collect($sheets)
            ->map(fn (array $sheet, int $index) => '<sheet name="'.$this->excelXmlEscape(Str::limit($sheet['name'], 31, '')).'" sheetId="'.($index + 1).'" r:id="rId'.($index + 1).'"/>')
            ->implode('');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetXml.'</sheets>'
            .'</workbook>';
    }

    private function xlsxWorkbookRelationships(array $sheets): string
    {
        $relationships = collect($sheets)
            ->map(fn (array $sheet, int $index) => '<Relationship Id="rId'.($index + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.($index + 1).'.xml"/>')
            ->push('<Relationship Id="rId'.(count($sheets) + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>')
            ->implode('');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$relationships.'</Relationships>';
    }

    private function xlsxWorksheetXml(array $rows, array $widths): string
    {
        $columns = collect($widths)
            ->map(fn (int $width, int $index) => '<col min="'.($index + 1).'" max="'.($index + 1).'" width="'.round($width / 7, 2).'" customWidth="1"/>')
            ->implode('');
        $merges = [];
        $rowXml = collect($rows)
            ->map(function (array $row, int $rowIndex) use (&$merges) {
                $column = 1;
                $cells = collect($row)
                    ->map(function ($cell) use (&$column, $rowIndex, &$merges) {
                        $mergeAcross = is_array($cell) && isset($cell['mergeAcross']) ? (int) $cell['mergeAcross'] : 0;
                        $reference = $this->xlsxCellReference($column, $rowIndex + 1);
                        if ($mergeAcross > 0) {
                            $merges[] = $reference.':'.$this->xlsxCellReference($column + $mergeAcross, $rowIndex + 1);
                        }
                        $column += $mergeAcross + 1;

                        return $this->xlsxCellXml($reference, $cell);
                    })
                    ->implode('');

                return '<row r="'.($rowIndex + 1).'">'.$cells.'</row>';
            })
            ->implode('');
        $mergeXml = $merges === []
            ? ''
            : '<mergeCells count="'.count($merges).'">'.collect($merges)->map(fn (string $ref) => '<mergeCell ref="'.$ref.'"/>')->implode('').'</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<cols>'.$columns.'</cols><sheetData>'.$rowXml.'</sheetData>'.$mergeXml.'</worksheet>';
    }

    private function xlsxCellXml(string $reference, $cell): string
    {
        $data = is_array($cell) ? ($cell['value'] ?? '') : $cell;
        $style = $this->xlsxStyleIndex(is_array($cell) ? ($cell['style'] ?? 'Cell') : 'Cell');

        if (is_int($data) || is_float($data)) {
            return '<c r="'.$reference.'" s="'.$style.'"><v>'.$data.'</v></c>';
        }

        return '<c r="'.$reference.'" s="'.$style.'" t="inlineStr"><is><t>'.$this->excelXmlEscape((string) $data).'</t></is></c>';
    }

    private function xlsxStyleIndex(string $style): int
    {
        return [
            'Default' => 0,
            'Title' => 1,
            'Subtitle' => 2,
            'Header' => 3,
            'Cell' => 4,
            'Signature' => 5,
            'DepartmentHeader' => 6,
            'HeaderNoLeft' => 7,
            'DepartmentHeaderNoLeft' => 8,
        ][$style] ?? 4;
    }

    private function xlsxCellReference(int $column, int $row): string
    {
        $letters = '';
        while ($column > 0) {
            $column--;
            $letters = chr(65 + ($column % 26)).$letters;
            $column = intdiv($column, 26);
        }

        return $letters.$row;
    }

    private function xlsxStylesXml(): string
    {
        $border = '<border><left style="thin"><color indexed="64"/></left><right style="thin"><color indexed="64"/></right><top style="thin"><color indexed="64"/></top><bottom style="thin"><color indexed="64"/></bottom></border>';
        $borderNoLeft = '<border><left/><right style="thin"><color indexed="64"/></right><top style="thin"><color indexed="64"/></top><bottom style="thin"><color indexed="64"/></bottom></border>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="6"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFD9EAF7"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFEEF4F7"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFFFF00"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFC6E0B4"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border>'.$border.$borderNoLeft.'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="9">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="4" borderId="2" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="5" borderId="2" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private function xlsxAppProperties(array $sheets): string
    {
        $sheetNames = collect($sheets)
            ->map(fn (array $sheet) => '<vt:lpstr>'.$this->excelXmlEscape($sheet['name']).'</vt:lpstr>')
            ->implode('');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            .'<Application>Waringin Helpdesk</Application><HeadingPairs><vt:vector size="2" baseType="variant"><vt:variant><vt:lpstr>Worksheets</vt:lpstr></vt:variant><vt:variant><vt:i4>'.count($sheets).'</vt:i4></vt:variant></vt:vector></HeadingPairs>'
            .'<TitlesOfParts><vt:vector size="'.count($sheets).'" baseType="lpstr">'.$sheetNames.'</vt:vector></TitlesOfParts>'
            .'</Properties>';
    }

    private function xlsxCoreProperties(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:creator>Waringin Helpdesk</dc:creator><cp:lastModifiedBy>Waringin Helpdesk</cp:lastModifiedBy>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.now()->toAtomString().'</dcterms:created>'
            .'<dcterms:modified xsi:type="dcterms:W3CDTF">'.now()->toAtomString().'</dcterms:modified>'
            .'</cp:coreProperties>';
    }

    private function excelXmlWorkbook(array $sheets): string
    {
        $worksheets = collect($sheets)
            ->map(fn (array $sheet) => $this->excelXmlWorksheet($sheet['name'], $sheet['rows'], $sheet['widths']))
            ->implode('');

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<?mso-application progid="Excel.Sheet"?>'."\n"
            .'<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" '
            .'xmlns:o="urn:schemas-microsoft-com:office:office" '
            .'xmlns:x="urn:schemas-microsoft-com:office:excel" '
            .'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" '
            .'xmlns:html="http://www.w3.org/TR/REC-html40">'
            .'<Styles>'
            .'<Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Font ss:FontName="Calibri" ss:Size="11"/></Style>'
            .'<Style ss:ID="Title"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Font ss:FontName="Calibri" ss:Size="12" ss:Bold="1"/><Interior ss:Color="#D9EAF7" ss:Pattern="Solid"/><Borders>'.$this->excelXmlBorders().'</Borders></Style>'
            .'<Style ss:ID="Subtitle"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1"/><Interior ss:Color="#EEF4F7" ss:Pattern="Solid"/><Borders>'.$this->excelXmlBorders().'</Borders></Style>'
            .'<Style ss:ID="Header"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1"/><Interior ss:Color="#FFFF00" ss:Pattern="Solid"/><Borders>'.$this->excelXmlBorders().'</Borders></Style>'
            .'<Style ss:ID="DepartmentHeader"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1"/><Interior ss:Color="#C6E0B4" ss:Pattern="Solid"/><Borders>'.$this->excelXmlBorders().'</Borders></Style>'
            .'<Style ss:ID="Cell"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Borders>'.$this->excelXmlBorders().'</Borders></Style>'
            .'<Style ss:ID="Signature"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1"/></Style>'
            .'</Styles>'
            .$worksheets
            .'</Workbook>';
    }

    private function excelXmlWorksheet(string $name, array $rows, array $widths): string
    {
        $columns = collect($widths)
            ->map(fn (int $width) => '<Column ss:AutoFitWidth="0" ss:Width="'.$width.'"/>')
            ->implode('');

        $rowXml = collect($rows)
            ->map(fn (array $row) => '<Row>'.$this->excelXmlCells($row).'</Row>')
            ->implode('');

        return '<Worksheet ss:Name="'.$this->excelXmlEscape(Str::limit($name, 31, '')).'"><Table>'.$columns.$rowXml.'</Table></Worksheet>';
    }

    private function excelXmlCells(array $row): string
    {
        return collect($row)
            ->map(function ($cell) {
                $data = is_array($cell) ? ($cell['value'] ?? '') : $cell;
                $style = is_array($cell) ? ($cell['style'] ?? 'Cell') : 'Cell';
                $mergeAcross = is_array($cell) && isset($cell['mergeAcross']) ? ' ss:MergeAcross="'.(int) $cell['mergeAcross'].'"' : '';
                $type = is_int($data) || is_float($data) ? 'Number' : 'String';

                return '<Cell ss:StyleID="'.$style.'"'.$mergeAcross.'><Data ss:Type="'.$type.'">'.$this->excelXmlEscape((string) $data).'</Data></Cell>';
            })
            ->implode('');
    }

    private function excelXmlBorders(): string
    {
        return '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>'
            .'<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>'
            .'<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>'
            .'<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>';
    }

    private function excelXmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function excelValue(?string $value): string
    {
        $value = trim((string) $value);

        return $value === '' ? '-' : $value;
    }

    private function accessPointPerformanceValue(AccessPoint $accessPoint): string
    {
        $performance = trim((string) $accessPoint->performance);

        return $performance === ''
            ? $this->performanceFromStatus($accessPoint->status)
            : $performance;
    }

    private function performanceFromStatus(?string $status): string
    {
        return strtolower((string) $status) === 'offline' ? '0%' : '85%';
    }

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

            $before = "{$sparepart->stock} {$sparepart->unit}";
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
            $this->recordSparepartHistory($sparepart, "Dipakai Tiket #{$ticket->ticket_code}", $before, "{$sparepart->stock} {$sparepart->unit}");
        }
    }

    private function filteredReports(Request $request, array $filters, string $sort)
    {
        return DailyReport::query()
            ->with('user')
            ->when($request->query('search', ''), function ($query, string $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('activity', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('hotelRecord', fn ($hotelQuery) => $hotelQuery->where('name', 'like', "%{$search}%"))
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->whereProfileNameLike($search));
                });
            })
            ->when($filters['date'], fn ($query, string $value) => $query->whereDate('work_date', $value))
            ->when($filters['staff'], fn ($query, string $value) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereProfileNameLike($value)))
            ->when($filters['hotel'], fn ($query, string $value) => $query->whereHotelName("%{$value}%", 'like'))
            ->when($filters['activity'], fn ($query, string $value) => $query->where('activity', 'like', "%{$value}%"))
            ->when($filters['status'], fn ($query, string $value) => $query->where('status', 'like', "%{$value}%"))
            ->when($filters['created'], fn ($query, string $value) => $query->whereDate('created_at', $value))
            ->orderBy('work_date', $sort === 'oldest' ? 'asc' : 'desc')
            ->orderBy('recorded_at', $sort === 'oldest' ? 'asc' : 'desc')
            ->orderBy('id', $sort === 'oldest' ? 'asc' : 'desc');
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

    private function reportRow(DailyReport $report): array
    {
        return [
            'id' => $report->id,
            'date' => $report->work_date?->format('d - m - Y'),
            'work_date' => $report->work_date?->toDateString(),
            'user' => $report->user?->name ?? '-',
            'activity' => $report->activity,
            'hotel' => $report->hotel,
            'status' => $report->status,
            'created' => $report->created_at?->format('d - m - Y'),
            'department' => $report->department,
            'description' => $report->description,
        ];
    }

    private function filteredDevices(array $filters, string $sort, string $search = '')
    {
        return DeviceInventory::query()
            ->when($search, function ($query, string $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('staff', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhereHas('hotelRecord', fn ($hotelQuery) => $hotelQuery->where('name', 'like', "%{$search}%"))
                        ->orWhere('type', 'like', "%{$search}%")
                        ->orWhere('device_type', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%")
                        ->orWhere('monitor', 'like', "%{$search}%")
                        ->orWhere('keyboard', 'like', "%{$search}%")
                        ->orWhere('mouse', 'like', "%{$search}%")
                        ->orWhere('printer', 'like', "%{$search}%")
                        ->orWhere('ups', 'like', "%{$search}%")
                        ->orWhere('spec', 'like', "%{$search}%")
                        ->orWhere('remarks', 'like', "%{$search}%");
                });
            })
            ->when($filters['staff'], fn ($query, string $value) => $query->where('staff', 'like', "%{$value}%"))
            ->when($filters['department'], fn ($query, string $value) => $query->where('department', 'like', "%{$value}%"))
            ->when($filters['hotel'], fn ($query, string $value) => $query->whereHotelName("%{$value}%", 'like'))
            ->when($filters['device'], fn ($query, string $value) => $query->where(fn ($deviceQuery) => $deviceQuery
                ->where('device_type', 'like', "%{$value}%")
                ->orWhere('model', 'like', "%{$value}%")))
            ->when($filters['type'], fn ($query, string $value) => $query->where('type', 'like', "%{$value}%"))
            ->when($filters['status'], fn ($query, string $value) => $query->where('status', 'like', "%{$value}%"))
            ->orderBy('created_at', $sort === 'oldest' ? 'asc' : 'desc')
            ->orderBy('id', $sort === 'oldest' ? 'asc' : 'desc');
    }

    private function devicePayload(Request $request): array
    {
        $validated = $request->validate([
            'hotel' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'staff' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'device_type' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(DeviceInventory::STATUSES)],
            'monitor' => ['nullable', 'string', 'max:255'],
            'keyboard' => ['nullable', 'string', 'max:255'],
            'mouse' => ['nullable', 'string', 'max:255'],
            'printer' => ['nullable', 'string', 'max:255'],
            'ups' => ['nullable', 'string', 'max:255'],
            'spec' => ['nullable', 'string'],
            'remarks' => ['nullable', 'string'],
        ]);

        $validated['type'] = $validated['type'] ?? ($validated['device_type'] ?? null);

        return $validated;
    }

    private function deviceRow(DeviceInventory $device): array
    {
        return $device->only([
            'id',
            'hotel',
            'department',
            'staff',
            'type',
            'device_type',
            'model',
            'status',
            'monitor',
            'keyboard',
            'mouse',
            'printer',
            'ups',
            'spec',
            'remarks',
        ]);
    }

    private function sparepartPayload(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:50'],
        ]);
    }

    private function sparepartRow(Sparepart $sparepart): array
    {
        return [
            'id' => $sparepart->id,
            'name' => $sparepart->name,
            'type' => $sparepart->type,
            'stock' => $sparepart->stock,
            'unit' => $sparepart->unit,
        ];
    }

    private function sparepartSnapshot(Sparepart $sparepart): string
    {
        return "{$sparepart->type}, {$sparepart->stock} {$sparepart->unit}";
    }

    private function recordSparepartHistory(Sparepart $sparepart, string $activity, string $before, string $after): void
    {
        SparepartHistory::create([
            'sparepart_id' => $sparepart->exists ? $sparepart->id : null,
            'user_id' => auth()->id(),
            'hotel' => $sparepart->hotel,
            'activity' => $activity,
            'sparepart_name' => $sparepart->name,
            'before' => $before,
            'after' => $after,
        ]);
    }

    private function sparepartHistoryRow(SparepartHistory $history): array
    {
        return [
            'date' => $history->created_at?->format('d - m - Y'),
            'activity' => $history->activity,
            'sparepart' => $history->sparepart_name,
            'before' => $history->before ?? '-',
            'after' => $history->after ?? '-',
            'staff' => $history->user?->name ?? '-',
        ];
    }

    private function accessPointPayload(Request $request): array
    {
        $validated = $request->validate([
            'hotel' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'mac' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'performance' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['mac_address'] = $validated['mac'] ?? null;
        unset($validated['mac']);
        if (isset($validated['performance']) && $validated['performance'] !== '') {
            $performance = trim((string) $validated['performance']);
            $validated['performance'] = is_numeric($performance)
                ? rtrim($performance, '%').'%'
                : $performance;
        } elseif (! empty($validated['status'])) {
            $validated['performance'] = $this->performanceFromStatus($validated['status']);
        }
        $validated['purchase_date'] = $this->normalizeAccessPointPurchaseDate($validated['purchase_date'] ?? null);

        return $validated;
    }

    private function normalizeAccessPointPurchaseDate(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd - m - Y', 'd-m-Y', 'd/m/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->format('d - m - Y');
            } catch (\Throwable) {
                continue;
            }
        }

        return Str::upper($value);
    }

    private function accessPointRow(AccessPoint $accessPoint): array
    {
        return [
            'id' => $accessPoint->id,
            'hotel' => $accessPoint->hotel,
            'name' => $accessPoint->name,
            'brand' => $accessPoint->brand,
            'type' => $accessPoint->type,
            'mac' => $accessPoint->mac_address,
            'position' => $accessPoint->position,
            'performance' => $this->accessPointPerformanceValue($accessPoint),
            'status' => $accessPoint->status,
            'purchase_date' => $accessPoint->purchase_date,
            'purchase_date_input' => $this->dateInputValue($accessPoint->purchase_date),
            'notes' => $accessPoint->notes,
        ];
    }

    private function dateInputValue(?string $value): string
    {
        if (! $value) {
            return '';
        }

        foreach (['Y-m-d', 'd - m - Y', 'd-m-Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->toDateString();
            } catch (\Throwable) {
                continue;
            }
        }

        return '';
    }

    private function accessPointRows(): array
    {
        return [
            ['id' => 1, 'hotel' => 'Hotel Luminor Jemursari', 'name' => 'Lantai 2 - 1', 'brand' => 'TP-Link', 'type' => 'EAP225', 'mac' => 'AB:W3:00:01:E4', 'position' => 'Koridor Timur', 'performance' => 'Stabil', 'status' => 'Online', 'purchase_date' => '12 - 01 - 2025', 'notes' => 'Cover area kamar 201 sampai 210.'],
            ['id' => 2, 'hotel' => 'Hotel Luminor Sidoarjo', 'name' => 'Lobby - 1', 'brand' => 'Ubiquiti', 'type' => 'U6+', 'mac' => 'AB:W3:00:01:E5', 'position' => 'Area Lobby', 'performance' => 'Perlu cek', 'status' => 'Offline', 'purchase_date' => '18 - 02 - 2025', 'notes' => 'Terakhir offline setelah restart router utama.'],
            ['id' => 3, 'hotel' => 'Hotel 88 Kedungsari', 'name' => 'Lantai 1 - 1', 'brand' => 'Ruijie', 'type' => 'RG-RAP2200', 'mac' => 'AB:W3:00:01:E6', 'position' => 'Koridor Kamar 105', 'performance' => 'Stabil', 'status' => 'Online', 'purchase_date' => '03 - 03 - 2025', 'notes' => 'Terhubung ke switch lantai 1.'],
            ['id' => 4, 'hotel' => 'Hotel 88 Embong Malang', 'name' => 'Lantai 3 - 1', 'brand' => 'Ubiquiti', 'type' => 'UAP-AC-LR', 'mac' => 'AB:W3:00:01:E3', 'position' => 'Depan Kamar 306', 'performance' => 'Stabil', 'status' => 'Online', 'purchase_date' => '08 - 12 - 2024', 'notes' => 'Perlu monitoring kanal pada jam ramai.'],
            ['id' => 5, 'hotel' => 'Hotel 88 Embong Kenongo', 'name' => 'Meeting Room - 1', 'brand' => 'TP-Link', 'type' => 'EAP245', 'mac' => 'AB:W3:00:01:E7', 'position' => 'Ruang Meeting', 'performance' => 'Stabil', 'status' => 'Online', 'purchase_date' => '21 - 04 - 2025', 'notes' => 'Diprioritaskan untuk event dan meeting.'],
        ];
    }

    private function findAccessPoint(int $id): array
    {
        return collect($this->accessPointRows())->firstWhere('id', $id) ?? $this->blankAccessPoint();
    }

    private function blankAccessPoint(): array
    {
        return [
            'id' => null,
            'hotel' => '',
            'name' => '',
            'brand' => '',
            'type' => '',
            'mac' => '',
            'position' => '',
            'performance' => '',
            'status' => '',
            'purchase_date' => '',
            'purchase_date_input' => '',
            'notes' => '',
        ];
    }

    private function hotelPayload(Request $request, ?Hotel $hotel = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $name = preg_replace('/\s+/', ' ', trim($validated['name']));
        $address = preg_replace('/\s+/', ' ', trim($validated['address'] ?? ''));

        if (Hotel::query()->where('name', $name)->when($hotel, fn ($query) => $query->whereKeyNot($hotel->id))->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Nama hotel sudah digunakan.',
            ]);
        }

        return [
            'name' => $name,
            'address' => $address ?: null,
            'is_active' => (bool) $validated['is_active'],
        ];
    }

    private function hotelRow(Hotel $hotel): array
    {
        return [
            'id' => $hotel->id,
            'name' => $hotel->name,
            'address' => $hotel->address,
            'is_active' => $hotel->is_active,
        ];
    }

    private function blankHotel(): array
    {
        return [
            'id' => null,
            'name' => '',
            'address' => '',
            'is_active' => true,
        ];
    }

    private function hotelUsageCount(string $hotel): int
    {
        $hotelId = Hotel::query()->where('name', $hotel)->value('id');

        return Ticket::where('hotel_id', $hotelId)->count()
            + DailyReport::where('hotel_id', $hotelId)->count()
            + DeviceInventory::where('hotel_id', $hotelId)->count()
            + Sparepart::where('hotel_id', $hotelId)->count()
            + AccessPoint::where('hotel_id', $hotelId)->count()
            + Employee::where('hotel_id', $hotelId)->count()
            + ItSupport::where('hotel_id', $hotelId)->count()
            + ItManager::where('hotel_id', $hotelId)->count();
    }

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

    private function accountRow(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'department' => $user->department,
            'hotel_unit' => $user->hotel_unit,
            'email' => $user->email,
            'role' => $user->role,
        ];
    }

    private function blankAccount(): array
    {
        return [
            'id' => null,
            'name' => '',
            'department' => '',
            'hotel_unit' => '',
            'email' => '',
            'role' => 'employee',
        ];
    }

    private function accountHotels(): array
    {
        return collect([
            ...$this->hotels(),
            ...Employee::query()
                ->with('hotelRecord')
                ->get()
                ->pluck('hotel_unit')
                ->all(),
        ])
            ->filter()
            ->unique()
            ->reject(fn (string $hotel) => $hotel === 'Waringin Hospitality')
            ->reject(fn (string $hotel) => $hotel === 'Jakarta Area')
            ->sort()
            ->values()
            ->all();
    }

    private function reportRows(): array
    {
        return [
            ['id' => 1, 'date' => '22 - 05 - 2026', 'user' => 'Nanda', 'activity' => 'Cek Wifi Koridor', 'hotel' => 'Hotel 88 Embong Malang', 'status' => 'Selesai', 'created' => '22 - 05 - 2026', 'department' => 'Sales', 'description' => 'Cek koneksi wifi koridor lantai 3.'],
            ['id' => 2, 'date' => '21 - 05 - 2026', 'user' => 'Argya', 'activity' => 'Cleaning', 'hotel' => 'Hotel 88 Embong Kenongo', 'status' => 'Selesai', 'created' => '21 - 05 - 2026', 'department' => 'Engineering', 'description' => 'Pembersihan perangkat printer dan PC operasional.'],
            ['id' => 3, 'date' => '20 - 05 - 2026', 'user' => 'Ezi', 'activity' => 'Cek CCTV', 'hotel' => 'Hotel Luminor Sidoarjo', 'status' => 'Proses', 'created' => '20 - 05 - 2026', 'department' => 'Front Office', 'description' => 'Cek kamera CCTV area lobby.'],
        ];
    }

    private function findReport(int $id): array
    {
        return collect($this->reportRows())->firstWhere('id', $id) ?? $this->blankReport();
    }

    private function blankReport(): array
    {
        return [
            'id' => null,
            'date' => '',
            'activity' => 'Cek Wifi Koridor',
            'hotel' => '',
            'department' => '',
            'status' => '',
            'description' => '',
        ];
    }

    private function reportActivities(): array
    {
        return ReportActivity::query()
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    private function deviceRows(): array
    {
        return [
            ['id' => 1, 'type' => 'Laptop', 'department' => 'HR', 'staff' => 'Nanda', 'device_type' => 'Asus X10', 'model' => 'Asus X10', 'monitor' => 'LG', 'keyboard' => 'Logitech', 'mouse' => 'Logitech', 'printer' => '-', 'ups' => 'APC', 'status' => 'Aktif', 'spec' => 'Windows 10, RAM 8, SSD 120GB', 'remarks' => 'Charger rusak', 'hotel' => 'Hotel 88 Embong Malang'],
            ['id' => 2, 'type' => 'Komputer', 'department' => 'Sales', 'staff' => 'Natan', 'device_type' => 'PC', 'model' => '-', 'monitor' => 'AOC', 'keyboard' => 'Logitech', 'mouse' => 'Logitech', 'printer' => '-', 'ups' => 'ICA', 'status' => 'Aktif', 'spec' => 'Windows 10, RAM 8, SSD 120GB', 'remarks' => 'Normal', 'hotel' => 'Hotel 88 Embong Malang'],
            ['id' => 3, 'type' => 'Laptop', 'department' => 'Front Office', 'staff' => 'Ezi', 'device_type' => 'Asus X12', 'model' => 'Asus X12', 'monitor' => 'Samsung', 'keyboard' => 'Logitech', 'mouse' => 'Logitech', 'printer' => '-', 'ups' => '-', 'status' => 'Tidak Aktif', 'spec' => 'Windows 11, RAM 16, SSD 256GB', 'remarks' => 'Baterai drop', 'hotel' => 'Hotel Luminor Jemursari'],
        ];
    }

    private function findDevice(int $id): array
    {
        return collect($this->deviceRows())->firstWhere('id', $id) ?? $this->blankDevice();
    }

    private function blankDevice(): array
    {
        return [
            'id' => null,
            'hotel' => '',
            'department' => '',
            'staff' => '',
            'type' => '',
            'device_type' => '',
            'model' => '',
            'status' => 'Aktif',
            'monitor' => '',
            'keyboard' => '',
            'mouse' => '',
            'printer' => '',
            'ups' => '',
            'spec' => '',
            'remarks' => '',
        ];
    }

    private function sparepartRows(): array
    {
        return [
            ['id' => 1, 'name' => 'Keyboard USB', 'type' => 'Peripheral', 'stock' => 8, 'unit' => 'pcs'],
            ['id' => 2, 'name' => 'Mouse Wireless', 'type' => 'Peripheral', 'stock' => 12, 'unit' => 'pcs'],
            ['id' => 3, 'name' => 'Toner Printer', 'type' => 'Printer', 'stock' => 5, 'unit' => 'box'],
        ];
    }

    private function sparepartChangeRows(): array
    {
        return [
            ['date' => '28 - 05 - 2026', 'activity' => 'Penambahan', 'sparepart' => 'Keyboard USB', 'before' => '-', 'after' => 'Peripheral, 8 pcs', 'staff' => 'Bima IT Support'],
            ['date' => '28 - 05 - 2026', 'activity' => 'Edit Jumlah', 'sparepart' => 'Mouse Wireless', 'before' => '10 pcs', 'after' => '12 pcs', 'staff' => 'Bima IT Support'],
            ['date' => '27 - 05 - 2026', 'activity' => 'Edit Tipe', 'sparepart' => 'Toner Printer', 'before' => 'Peripheral', 'after' => 'Printer', 'staff' => 'Bima IT Support'],
            ['date' => '26 - 05 - 2026', 'activity' => 'Hapus', 'sparepart' => 'Kabel HDMI', 'before' => 'Display, 3 pcs', 'after' => '-', 'staff' => 'Bima IT Support'],
        ];
    }

    private function findSparepart(int $id): array
    {
        return collect($this->sparepartRows())->firstWhere('id', $id) ?? $this->blankSparepart();
    }

    private function blankSparepart(): array
    {
        return [
            'id' => null,
            'name' => '',
            'type' => '',
            'stock' => 0,
            'unit' => 'pcs',
        ];
    }
}

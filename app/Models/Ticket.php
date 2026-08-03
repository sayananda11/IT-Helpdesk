<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use BelongsToHotel, HasFactory, SoftDeletes;

    public const PRIORITIES = [
        'P1' => ['label' => 'Kritis', 'sla' => '1-6 jam', 'minutes' => 360],
        'P2' => ['label' => 'Tinggi', 'sla' => '6-12 jam', 'minutes' => 720],
        'P3' => ['label' => 'Sedang', 'sla' => '1-3 hari', 'minutes' => 4320],
        'P4' => ['label' => 'Rendah', 'sla' => '3-7 hari', 'minutes' => 10080],
    ];

    protected $fillable = [
        'ticket_code',
        'user_id',
        'assigned_to',
        'report',
        'priority_override',
        'department',
        'hotel_id',
        'hotel',
        'description',
        'action_note',
        'status',
        'is_pinned',
        'reported_at',
        'processed_at',
        'resolved_at',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'reported_at' => 'datetime',
            'processed_at' => 'datetime',
            'resolved_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ticket_code';
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')->withTrashed();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(HelpdeskNotification::class);
    }

    public function sparepartUsages(): HasMany
    {
        return $this->hasMany(TicketSparepartUsage::class);
    }

    public function progressNotes(): HasMany
    {
        return $this->hasMany(TicketProgressNote::class);
    }

    public function scopeOrderByTicketRecency(Builder $query, string $direction = 'desc'): Builder
    {
        $direction = strtolower($direction) === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderBy('is_pinned', 'desc')
            ->orderBy('reported_at', $direction)
            ->orderByRaw('LENGTH(ticket_code) '.$direction)
            ->orderBy('ticket_code', $direction)
            ->orderBy('id', $direction);
    }

    public static function nextCode(): string
    {
        $lastNumber = self::withTrashed()
            ->pluck('ticket_code')
            ->map(fn (string $code): int => preg_match('/^T(\d+)$/', $code, $matches) ? (int) $matches[1] : 0)
            ->max() ?? 0;

        $next = $lastNumber + 1;

        do {
            $code = 'T'.$next;
            $next++;
        } while (self::withTrashed()->where('ticket_code', $code)->exists());

        return $code;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'baru' => 'Baru',
            'proses' => 'Proses',
            'konfirmasi' => 'Konfirmasi',
            'selesai' => 'Selesai',
            'overdue' => 'Overdue',
            'batal' => 'Batal',
            default => ucfirst($this->status),
        };
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'selesai' => 'done',
            'proses' => 'process',
            'konfirmasi' => 'confirm',
            'baru' => 'new',
            'overdue' => 'overdue',
            'batal' => 'cancel',
            default => 'return',
        };
    }

    public function getPriorityAttribute($value): string
    {
        return $this->priority_override ?: ($value ?: TicketReportCategory::priorityFor($this->report));
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority ?? 'P4']['label'] ?? self::PRIORITIES['P4']['label'];
    }

    public function priorityClass(): string
    {
        return strtolower($this->priority ?? 'P4');
    }

    public function prioritySlaLabel(): string
    {
        return self::PRIORITIES[$this->priority ?? 'P4']['sla'] ?? self::PRIORITIES['P4']['sla'];
    }

    public function overdueDeadline(): ?\Illuminate\Support\Carbon
    {
        if (! $this->reported_at) {
            return null;
        }

        $minutes = self::PRIORITIES[$this->priority ?? 'P4']['minutes'] ?? self::PRIORITIES['P4']['minutes'];

        return $this->reported_at->copy()->addMinutes($minutes);
    }

    public function isOverdue(): bool
    {
        if ($this->status === 'overdue') {
            return true;
        }

        if (! in_array($this->status, ['baru', 'proses'], true)) {
            return false;
        }

        return $this->overdueDeadline()?->isPast() ?? false;
    }

    public function journeyStatus(): ?string
    {
        if ($this->status === 'overdue') {
            return $this->assigned_to ? 'proses' : 'baru';
        }

        return in_array($this->status, ['baru', 'proses', 'konfirmasi', 'selesai'], true)
            ? $this->status
            : null;
    }

    public static function statusJourneySteps(): array
    {
        return [
            ['key' => 'baru', 'label' => 'Baru', 'time' => 'reported_at'],
            ['key' => 'proses', 'label' => 'Proses', 'time' => 'processed_at'],
            ['key' => 'konfirmasi', 'label' => 'Konfirmasi', 'time' => 'resolved_at'],
            ['key' => 'selesai', 'label' => 'Selesai', 'time' => 'confirmed_at'],
        ];
    }

    public static function markOverdueTickets(): int
    {
        $updated = 0;

        self::query()
            ->where('status', 'overdue')
            ->whereNotNull('assigned_to')
            ->get()
            ->each(fn (Ticket $ticket) => $ticket->notifyOverdueAssignee());

        self::query()
            ->whereIn('status', ['baru', 'proses'])
            ->whereNotNull('reported_at')
            ->get()
            ->each(function (Ticket $ticket) use (&$updated) {
                if (! $ticket->isOverdue()) {
                    return;
                }

                $ticket->forceFill(['status' => 'overdue'])->save();
                $ticket->notifyOverdueAssignee();
                $updated++;
            });

        return $updated;
    }

    public function notifyOverdueAssignee(): void
    {
        if (! $this->assigned_to) {
            return;
        }

        HelpdeskNotification::firstOrCreate(
            [
                'user_id' => $this->assigned_to,
                'ticket_id' => $this->id,
                'type' => 'ticket_overdue',
            ],
            [
                'title' => 'Tiket overdue',
                'body' => "Tiket #{$this->ticket_code} melewati batas pengerjaan {$this->priorityLabel()}.",
            ],
        );
    }
}

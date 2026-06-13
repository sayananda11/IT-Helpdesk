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

    protected $fillable = [
        'ticket_code',
        'user_id',
        'assigned_to',
        'report',
        'department',
        'hotel_id',
        'hotel',
        'description',
        'action_note',
        'status',
        'is_pinned',
        'reported_at',
        'resolved_at',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'reported_at' => 'datetime',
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
            'batal' => 'cancel',
            default => 'return',
        };
    }
}

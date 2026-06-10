<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DailyReport extends Model
{
    use BelongsToHotel, SoftDeletes;

    protected $fillable = [
        'user_id',
        'work_date',
        'recorded_at',
        'activity',
        'hotel_id',
        'hotel',
        'department',
        'status',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'recorded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}

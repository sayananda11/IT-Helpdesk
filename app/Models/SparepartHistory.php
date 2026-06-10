<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SparepartHistory extends Model
{
    use BelongsToHotel;

    protected $fillable = [
        'sparepart_id',
        'user_id',
        'hotel_id',
        'hotel',
        'activity',
        'sparepart_name',
        'before',
        'after',
    ];

    public function sparepart(): BelongsTo
    {
        return $this->belongsTo(Sparepart::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}

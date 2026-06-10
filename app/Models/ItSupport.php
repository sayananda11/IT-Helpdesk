<?php

namespace App\Models;

use App\Models\Concerns\HasHotelUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItSupport extends Model
{
    use HasHotelUnit;

    protected $fillable = [
        'name',
        'department',
        'hotel_id',
        'hotel_unit',
        'profile_photo_path',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

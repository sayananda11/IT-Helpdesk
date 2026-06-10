<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sparepart extends Model
{
    use BelongsToHotel, SoftDeletes;

    protected $fillable = [
        'hotel_id',
        'hotel',
        'name',
        'type',
        'stock',
        'unit',
    ];

    public function histories(): HasMany
    {
        return $this->hasMany(SparepartHistory::class);
    }

    public function ticketUsages(): HasMany
    {
        return $this->hasMany(TicketSparepartUsage::class);
    }
}

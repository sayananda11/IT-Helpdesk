<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccessPoint extends Model
{
    use BelongsToHotel, SoftDeletes;

    protected $fillable = [
        'hotel_id',
        'hotel',
        'name',
        'brand',
        'type',
        'mac_address',
        'position',
        'performance',
        'status',
        'purchase_date',
        'notes',
    ];
}

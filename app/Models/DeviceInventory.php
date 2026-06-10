<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeviceInventory extends Model
{
    use BelongsToHotel, SoftDeletes;

    public const STATUSES = ['Aktif', 'Tidak Aktif'];

    protected $fillable = [
        'hotel_id',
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
    ];

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    public function setStatusAttribute(?string $value): void
    {
        $this->attributes['status'] = $value === 'Tidak Aktif' ? 'Tidak Aktif' : 'Aktif';
    }
}

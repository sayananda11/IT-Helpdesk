<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceRecord extends Model
{
    use BelongsToHotel, SoftDeletes;

    protected $fillable = [
        'device_inventory_id',
        'user_id',
        'maintenance_date',
        'hotel_id',
        'hotel',
        'department',
        'staff',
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
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'maintenance_date' => 'date',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(DeviceInventory::class, 'device_inventory_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function spareparts(): BelongsToMany
    {
        return $this->belongsToMany(Sparepart::class, 'maintenance_record_sparepart')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function setStatusAttribute(?string $value): void
    {
        $this->attributes['status'] = $value === 'Tidak Aktif' ? 'Tidak Aktif' : 'Aktif';
    }
}

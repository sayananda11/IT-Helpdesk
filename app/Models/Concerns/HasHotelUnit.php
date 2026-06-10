<?php

namespace App\Models\Concerns;

use App\Models\Hotel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasHotelUnit
{
    public function hotelRecord(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'hotel_id');
    }

    public function getHotelUnitAttribute(): ?string
    {
        return $this->hotelRecord?->name;
    }

    public function setHotelUnitAttribute(?string $value): void
    {
        $name = trim((string) $value);

        $this->attributes['hotel_id'] = $name === '' || in_array($name, ['Jakarta Area', 'Waringin Hospitality'], true)
            ? null
            : Hotel::query()->firstOrCreate(['name' => $name], ['is_active' => true])->id;

        $this->unsetRelation('hotelRecord');
    }
}

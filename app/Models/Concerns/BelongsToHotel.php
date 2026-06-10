<?php

namespace App\Models\Concerns;

use App\Models\Hotel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToHotel
{
    public function hotelRecord(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'hotel_id');
    }

    public function getHotelAttribute(): ?string
    {
        return $this->hotelRecord?->name;
    }

    public function setHotelAttribute(?string $value): void
    {
        $name = trim((string) $value);

        $this->attributes['hotel_id'] = $name === ''
            ? null
            : Hotel::query()->firstOrCreate(['name' => $name], ['is_active' => true])->id;

        $this->unsetRelation('hotelRecord');
    }

    public function scopeWhereHotelName(Builder $query, string $value, string $operator = '='): Builder
    {
        return $query->whereHas('hotelRecord', fn (Builder $hotelQuery) => $hotelQuery->where('name', $operator, $value));
    }

    public function scopeOrderByHotelName(Builder $query, string $direction = 'asc'): Builder
    {
        return $query->orderBy(
            Hotel::query()
                ->select('name')
                ->whereColumn('hotels.id', $query->qualifyColumn('hotel_id')),
            $direction,
        );
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $addresses = [
            'Hotel 88 Embong Malang' => 'Jl. Embong Malang No. 84, Tegalsari, Surabaya',
            'Hotel 88 Embong Kenongo' => 'Jl. Embong Kenongo No. 11–17, Genteng, Surabaya 60271',
            'Hotel 88 Kedungsari' => 'Jl. Kedungsari No. 78, Tegalsari, Surabaya 60261',
            'Hotel Luminor Jemursari' => 'Jl. Raya Jemursari No. 206–208, Kecamatan Tenggilis Mejoyo, Surabaya 60292',
            'Hotel Luminor Sidoarjo' => 'Jl. Pahlawan, Jetis, Lemahputro, Sidoarjo 61213',
        ];

        $hotelNames = collect(array_keys($addresses));

        foreach ([
            ['users', 'hotel_unit'],
            ['tickets', 'hotel'],
            ['daily_reports', 'hotel'],
            ['device_inventories', 'hotel'],
            ['spareparts', 'hotel'],
            ['access_points', 'hotel'],
        ] as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            $hotelNames = $hotelNames->merge(
                DB::table($table)
                    ->whereNotNull($column)
                    ->pluck($column)
                    ->all()
            );
        }

        $now = now();
        $hotelNames
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->reject(fn (string $name) => in_array($name, ['Jakarta Area', 'Waringin Hospitality', 'Hotel 88 Mangga Besar'], true))
            ->unique()
            ->sort()
            ->values()
            ->each(fn (string $name) => DB::table('hotels')->insert([
                'name' => $name,
                'address' => $addresses[$name] ?? null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('hotels');
    }
};

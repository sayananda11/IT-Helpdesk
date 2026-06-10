<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private array $hotelTables = [
        'tickets' => 'hotel',
        'daily_reports' => 'hotel',
        'device_inventories' => 'hotel',
        'spareparts' => 'hotel',
        'sparepart_histories' => 'hotel',
        'maintenance_records' => 'hotel',
        'access_points' => 'hotel',
    ];

    /**
     * @var array<string, string>
     */
    private array $profileTables = [
        'it_managers' => 'hotel_unit',
        'it_supports' => 'hotel_unit',
        'employees' => 'hotel_unit',
    ];

    public function up(): void
    {
        foreach ($this->hotelTables as $table => $column) {
            DB::table($table)
                ->whereNotNull($column)
                ->distinct()
                ->pluck($column)
                ->filter(fn (?string $hotel) => filled(trim((string) $hotel)))
                ->each(fn (string $hotel) => DB::table('hotels')->updateOrInsert(
                    ['name' => trim($hotel)],
                    ['is_active' => true, 'updated_at' => now(), 'created_at' => now()],
                ));
        }

        foreach (array_merge($this->hotelTables, $this->profileTables) as $table => $column) {
            Schema::table($table, function (Blueprint $table) {
                $table->foreignId('hotel_id')->nullable()->constrained()->nullOnDelete();
            });

            DB::table($table)
                ->whereNotNull($column)
                ->orderBy('id')
                ->each(function ($record) use ($table, $column) {
                    $name = trim((string) $record->{$column});

                    if ($name === '' || in_array($name, ['Jakarta Area', 'Waringin Hospitality'], true)) {
                        return;
                    }

                    $hotelId = DB::table('hotels')->where('name', $name)->value('id');

                    if ($hotelId) {
                        DB::table($table)->where('id', $record->id)->update(['hotel_id' => $hotelId]);
                    }
                });

            Schema::table($table, function (Blueprint $table) use ($column) {
                $table->dropColumn($column);
            });
        }

        Schema::create('ticket_sparepart_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sparepart_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sparepart_name');
            $table->string('unit')->nullable();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_sparepart_usages');

        foreach (array_merge($this->hotelTables, $this->profileTables) as $table => $column) {
            Schema::table($table, function (Blueprint $table) use ($column) {
                $table->string($column)->nullable();
            });

            DB::table($table)
                ->whereNotNull('hotel_id')
                ->orderBy('id')
                ->each(function ($record) use ($table, $column) {
                    DB::table($table)
                        ->where('id', $record->id)
                        ->update([$column => DB::table('hotels')->where('id', $record->hotel_id)->value('name')]);
                });

            Schema::table($table, function (Blueprint $table) {
                $table->dropConstrainedForeignId('hotel_id');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_activities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        $now = now();
        DB::table('report_activities')->insert([
            ['name' => 'Cek Wifi Koridor', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cleaning', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Repasta', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cek CCTV', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Dampingi Teknisi', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Perbaiki Kabel', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kegiatan di luar tiket', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('report_activities');
    }
};

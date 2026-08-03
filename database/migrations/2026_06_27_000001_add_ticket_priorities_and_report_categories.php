<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('status', 30)->default('baru')->change();
        });

        Schema::create('ticket_report_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('priority', 2)->default('P4');
            $table->timestamps();
        });

        $now = now();
        DB::table('ticket_report_categories')->insert([
            ['name' => 'PC down', 'priority' => 'P1', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pelanggaran keamanan', 'priority' => 'P1', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kendala aplikasi', 'priority' => 'P2', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Antrean email', 'priority' => 'P2', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Upgrade spare part', 'priority' => 'P3', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Instalasi perangkat lunak', 'priority' => 'P4', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Permintaan akses', 'priority' => 'P4', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Lainnya', 'priority' => 'P4', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_report_categories');

        Schema::table('tickets', function (Blueprint $table) {
            $table->string('status', 30)->default('baru')->change();
        });
    }
};

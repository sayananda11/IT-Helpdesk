<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE tickets MODIFY status ENUM('baru','proses','konfirmasi','selesai','batal','dikembalikan') NOT NULL DEFAULT 'baru'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE tickets MODIFY status ENUM('baru','proses','selesai','batal','dikembalikan') NOT NULL DEFAULT 'baru'");
    }
};

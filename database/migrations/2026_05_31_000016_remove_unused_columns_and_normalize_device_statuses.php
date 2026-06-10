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
            $table->dropColumn(['category', 'priority']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_username_unique');
            $table->dropColumn('username');
        });

        foreach (['device_inventories', 'maintenance_records'] as $table) {
            DB::table($table)
                ->whereRaw("LOWER(COALESCE(status, '')) <> ?", ['tidak aktif'])
                ->update(['status' => 'Aktif']);

            DB::table($table)
                ->whereRaw("LOWER(COALESCE(status, '')) = ?", ['tidak aktif'])
                ->update(['status' => 'Tidak Aktif']);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('email');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->string('category')->nullable()->after('report');
            $table->enum('priority', ['normal', 'sedang', 'tinggi'])->default('normal')->after('description');
        });
    }
};

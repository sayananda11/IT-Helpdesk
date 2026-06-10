<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_inventories', function (Blueprint $table) {
            if (! Schema::hasColumn('device_inventories', 'ups')) {
                $table->string('ups')->nullable()->after('printer');
            }
        });

        Schema::table('maintenance_records', function (Blueprint $table) {
            if (! Schema::hasColumn('maintenance_records', 'ups')) {
                $table->string('ups')->nullable()->after('printer');
            }
        });
    }

    public function down(): void
    {
        Schema::table('device_inventories', function (Blueprint $table) {
            if (Schema::hasColumn('device_inventories', 'ups')) {
                $table->dropColumn('ups');
            }
        });

        Schema::table('maintenance_records', function (Blueprint $table) {
            if (Schema::hasColumn('maintenance_records', 'ups')) {
                $table->dropColumn('ups');
            }
        });
    }
};

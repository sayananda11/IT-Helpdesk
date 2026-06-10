<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('access_points')) {
            return;
        }

        if (! Schema::hasColumn('access_points', 'performance')) {
            Schema::table('access_points', function (Blueprint $table) {
                $table->string('performance')->nullable()->after('position');
            });
        }

        DB::table('access_points')
            ->where(fn ($query) => $query->whereNull('performance')->orWhere('performance', ''))
            ->whereRaw('LOWER(COALESCE(status, "")) = ?', ['offline'])
            ->update(['performance' => '0%']);

        DB::table('access_points')
            ->where(fn ($query) => $query->whereNull('performance')->orWhere('performance', ''))
            ->update(['performance' => '85%']);
    }

    public function down(): void
    {
        // Keep the column because newer installs create it in the main support feature migration.
    }
};

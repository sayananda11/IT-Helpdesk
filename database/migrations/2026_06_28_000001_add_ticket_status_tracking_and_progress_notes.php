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
            if (! Schema::hasColumn('tickets', 'processed_at')) {
                $table->timestamp('processed_at')->nullable()->after('reported_at');
            }
        });

        DB::table('tickets')
            ->whereNotNull('assigned_to')
            ->whereNotNull('reported_at')
            ->whereNull('processed_at')
            ->update(['processed_at' => DB::raw('reported_at')]);

        Schema::create('ticket_progress_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_progress_notes');

        Schema::table('tickets', function (Blueprint $table) {
            if (Schema::hasColumn('tickets', 'processed_at')) {
                $table->dropColumn('processed_at');
            }
        });
    }
};

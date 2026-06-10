<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            if (! Schema::hasColumn('hotels', 'address')) {
                $table->text('address')->nullable()->after('name');
            }
        });

        $addresses = [
            'Hotel Luminor Jemursari' => 'Jl. Raya Jemursari No. 206–208, Kecamatan Tenggilis Mejoyo, Surabaya 60292',
            'Hotel Luminor Sidoarjo' => 'Jl. Pahlawan, Jetis, Lemahputro, Sidoarjo 61213',
            'Hotel 88 Kedungsari' => 'Jl. Kedungsari No. 78, Tegalsari, Surabaya 60261',
            'Hotel 88 Embong Malang' => 'Jl. Embong Malang No. 84, Tegalsari, Surabaya',
            'Hotel 88 Embong Kenongo' => 'Jl. Embong Kenongo No. 11–17, Genteng, Surabaya 60271',
        ];

        foreach ($addresses as $hotel => $address) {
            DB::table('hotels')->updateOrInsert(
                ['name' => $hotel],
                ['address' => $address, 'is_active' => true, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        $dummyTicketIds = DB::table('tickets')
            ->where('hotel', 'Hotel 88 Mangga Besar')
            ->pluck('id');

        if ($dummyTicketIds->isNotEmpty()) {
            DB::table('ticket_messages')->whereIn('ticket_id', $dummyTicketIds)->delete();
            DB::table('helpdesk_notifications')->whereIn('ticket_id', $dummyTicketIds)->delete();
            DB::table('tickets')->whereIn('id', $dummyTicketIds)->delete();
        }

        DB::table('users')
            ->where('hotel_unit', 'Hotel 88 Mangga Besar')
            ->update(['hotel_unit' => null, 'updated_at' => now()]);

        DB::table('hotels')
            ->where('name', 'Hotel 88 Mangga Besar')
            ->delete();
    }

    public function down(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            if (Schema::hasColumn('hotels', 'address')) {
                $table->dropColumn('address');
            }
        });
    }
};

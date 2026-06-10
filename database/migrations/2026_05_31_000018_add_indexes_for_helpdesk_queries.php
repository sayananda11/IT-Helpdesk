<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->index(['user_id', 'is_pinned', 'reported_at'], 'tickets_user_pin_reported_idx');
            $table->index(['assigned_to', 'status', 'reported_at'], 'tickets_assignee_status_reported_idx');
            $table->index(['hotel_id', 'reported_at'], 'tickets_hotel_reported_idx');
        });

        Schema::table('daily_reports', function (Blueprint $table) {
            $table->index(['hotel_id', 'work_date'], 'reports_hotel_workdate_idx');
        });

        Schema::table('device_inventories', function (Blueprint $table) {
            $table->index(['hotel_id', 'department', 'staff'], 'devices_hotel_department_staff_idx');
        });

        Schema::table('spareparts', function (Blueprint $table) {
            $table->index(['hotel_id', 'name'], 'spareparts_hotel_name_idx');
        });

        Schema::table('sparepart_histories', function (Blueprint $table) {
            $table->index(['hotel_id', 'created_at'], 'sparepart_histories_hotel_created_idx');
        });

        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->index(['hotel_id', 'maintenance_date'], 'maintenance_hotel_date_idx');
        });

        Schema::table('access_points', function (Blueprint $table) {
            $table->index(['hotel_id', 'created_at'], 'access_points_hotel_created_idx');
        });

        Schema::table('ticket_messages', function (Blueprint $table) {
            $table->index(['ticket_id', 'created_at'], 'ticket_messages_ticket_created_idx');
        });

        Schema::table('helpdesk_notifications', function (Blueprint $table) {
            $table->index(['user_id', 'type', 'read_at'], 'notifications_user_type_read_idx');
        });

        Schema::table('ticket_sparepart_usages', function (Blueprint $table) {
            $table->index(['ticket_id', 'created_at'], 'ticket_usages_ticket_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('tickets_user_pin_reported_idx');
            $table->dropIndex('tickets_assignee_status_reported_idx');
            $table->dropIndex('tickets_hotel_reported_idx');
        });

        Schema::table('daily_reports', fn (Blueprint $table) => $table->dropIndex('reports_hotel_workdate_idx'));
        Schema::table('device_inventories', fn (Blueprint $table) => $table->dropIndex('devices_hotel_department_staff_idx'));
        Schema::table('spareparts', fn (Blueprint $table) => $table->dropIndex('spareparts_hotel_name_idx'));
        Schema::table('sparepart_histories', fn (Blueprint $table) => $table->dropIndex('sparepart_histories_hotel_created_idx'));
        Schema::table('maintenance_records', fn (Blueprint $table) => $table->dropIndex('maintenance_hotel_date_idx'));
        Schema::table('access_points', fn (Blueprint $table) => $table->dropIndex('access_points_hotel_created_idx'));
        Schema::table('ticket_messages', fn (Blueprint $table) => $table->dropIndex('ticket_messages_ticket_created_idx'));
        Schema::table('helpdesk_notifications', fn (Blueprint $table) => $table->dropIndex('notifications_user_type_read_idx'));
        Schema::table('ticket_sparepart_usages', fn (Blueprint $table) => $table->dropIndex('ticket_usages_ticket_created_idx'));
    }
};

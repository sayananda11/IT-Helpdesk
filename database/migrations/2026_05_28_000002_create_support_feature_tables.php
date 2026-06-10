<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('work_date');
            $table->string('activity');
            $table->string('hotel');
            $table->string('department')->nullable();
            $table->string('status')->default('Selesai');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('device_inventories', function (Blueprint $table) {
            $table->id();
            $table->string('hotel');
            $table->string('department')->nullable();
            $table->string('staff')->nullable();
            $table->string('type')->nullable();
            $table->string('device_type')->nullable();
            $table->string('model')->nullable();
            $table->string('status')->nullable();
            $table->string('monitor')->nullable();
            $table->string('keyboard')->nullable();
            $table->string('mouse')->nullable();
            $table->string('printer')->nullable();
            $table->string('ups')->nullable();
            $table->text('spec')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('spareparts', function (Blueprint $table) {
            $table->id();
            $table->string('hotel');
            $table->string('name');
            $table->string('type')->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->string('unit')->default('pcs');
            $table->timestamps();
        });

        Schema::create('sparepart_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sparepart_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('hotel');
            $table->string('activity');
            $table->string('sparepart_name');
            $table->text('before')->nullable();
            $table->text('after')->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_inventory_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('maintenance_date');
            $table->string('hotel');
            $table->string('department')->nullable();
            $table->string('staff')->nullable();
            $table->string('device_type')->nullable();
            $table->string('model')->nullable();
            $table->string('status')->nullable();
            $table->string('monitor')->nullable();
            $table->string('keyboard')->nullable();
            $table->string('mouse')->nullable();
            $table->string('printer')->nullable();
            $table->string('ups')->nullable();
            $table->text('spec')->nullable();
            $table->text('remarks')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_record_sparepart', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sparepart_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();
        });

        Schema::create('access_points', function (Blueprint $table) {
            $table->id();
            $table->string('hotel');
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('type')->nullable();
            $table->string('mac_address')->nullable();
            $table->string('position')->nullable();
            $table->string('performance')->nullable();
            $table->string('status')->nullable();
            $table->string('purchase_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_points');
        Schema::dropIfExists('maintenance_record_sparepart');
        Schema::dropIfExists('maintenance_records');
        Schema::dropIfExists('sparepart_histories');
        Schema::dropIfExists('spareparts');
        Schema::dropIfExists('device_inventories');
        Schema::dropIfExists('daily_reports');
    }
};

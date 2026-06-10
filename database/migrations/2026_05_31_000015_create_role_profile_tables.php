<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createProfileTable('it_managers');
        $this->createProfileTable('it_supports');
        $this->createProfileTable('employees');

        $profileTables = [
            'manager' => 'it_managers',
            'support' => 'it_supports',
            'employee' => 'employees',
        ];

        DB::table('users')
            ->select(['id', 'role', 'name', 'department', 'hotel_unit', 'profile_photo_path', 'created_at', 'updated_at'])
            ->orderBy('id')
            ->each(function ($user) use ($profileTables) {
                DB::table($profileTables[$user->role])->insert([
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'department' => $user->department,
                    'hotel_unit' => $user->hotel_unit,
                    'profile_photo_path' => $user->profile_photo_path,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ]);
            });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['name', 'department', 'hotel_unit', 'profile_photo_path']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
            $table->string('hotel_unit')->nullable()->after('role');
            $table->string('profile_photo_path')->nullable()->after('hotel_unit');
            $table->string('department')->nullable()->after('profile_photo_path');
        });

        foreach ([
            'manager' => 'it_managers',
            'support' => 'it_supports',
            'employee' => 'employees',
        ] as $role => $table) {
            DB::table($table)->orderBy('user_id')->each(function ($profile) use ($role) {
                DB::table('users')
                    ->where('id', $profile->user_id)
                    ->where('role', $role)
                    ->update([
                        'name' => $profile->name,
                        'department' => $profile->department,
                        'hotel_unit' => $profile->hotel_unit,
                        'profile_photo_path' => $profile->profile_photo_path,
                    ]);
            });
        }

        Schema::dropIfExists('employees');
        Schema::dropIfExists('it_supports');
        Schema::dropIfExists('it_managers');
    }

    private function createProfileTable(string $tableName): void
    {
        Schema::create($tableName, function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('department')->nullable();
            $table->string('hotel_unit')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
        });
    }
};

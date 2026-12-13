<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Vehicle types become a catalog the admin manages (like parcel
 * types): Ahmed's three — شاحنة / هيلوكس / دراجة نارية — plus any
 * type he adds later. Existing vehicles keep working: pickup is
 * renamed to hilux (the same class in his list), and any other
 * type already in use (e.g. van) is carried into the catalog.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('vehicle_types')->insert([
            ['code' => 'truck', 'name_ar' => 'شاحنة', 'name_en' => 'Truck', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'hilux', 'name_ar' => 'هيلوكس', 'name_en' => 'Hilux', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'motorcycle', 'name_ar' => 'دراجة نارية', 'name_en' => 'Motorcycle', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('vehicles')->where('type', 'pickup')->update(['type' => 'hilux']);

        $known = ['truck' => 'شاحنة', 'hilux' => 'هيلوكس', 'motorcycle' => 'دراجة نارية', 'van' => 'فان'];
        $existing = DB::table('vehicles')->distinct()->pluck('type');
        foreach ($existing as $code) {
            if (! DB::table('vehicle_types')->where('code', $code)->exists()) {
                DB::table('vehicle_types')->insert([
                    'code' => $code,
                    'name_ar' => $known[$code] ?? $code,
                    'name_en' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('vehicles')->where('type', 'hilux')->update(['type' => 'pickup']);
        Schema::dropIfExists('vehicle_types');
    }
};

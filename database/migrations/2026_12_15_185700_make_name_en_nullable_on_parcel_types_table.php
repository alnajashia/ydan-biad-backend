<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-added parcel types may have no English name (same as
 * vehicle_types); the Arabic name is the required one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parcel_types', function (Blueprint $table) {
            $table->string('name_en')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('parcel_types', function (Blueprint $table) {
            $table->string('name_en')->nullable(false)->change();
        });
    }
};

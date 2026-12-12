<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop the stored city/district name strings from customers.
     *
     * The customer address is identified by the city_id / district_id
     * foreign keys only — names are resolved from the cities/districts
     * tables when displayed, so a stored name can never go stale or
     * mismatch the reference data.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['city', 'district']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('city')->nullable();
            $table->string('district')->nullable();
        });
    }
};

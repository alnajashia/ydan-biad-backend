<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pickup-assignment redesign (2026-12-16):
 *  - the intra-city pickup fee lives on the district, falling back to
 *    the city (branch delivery_price is no longer a pricing source);
 *  - a shipment carries its pickup city/district so every branch in
 *    that district (or city, when the district has no branch) can see
 *    it in the pickup queue;
 *  - pickup_assigned_branch_id records which branch claimed the
 *    pickup by assigning its courier (sender_branch_id is only set
 *    when a branch employee confirms physical receipt).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            $table->decimal('delivery_price', 10, 2)->nullable();
        });

        Schema::table('districts', function (Blueprint $table) {
            $table->decimal('delivery_price', 10, 2)->nullable();
        });

        // Ahmed 2026-12-16: branch delivery_price is removed entirely;
        // district/city prices are the only sources.
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn('delivery_price');
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('pickup_city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('pickup_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('pickup_assigned_branch_id')->nullable()->constrained('branches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pickup_assigned_branch_id');
            $table->dropConstrainedForeignId('pickup_district_id');
            $table->dropConstrainedForeignId('pickup_city_id');
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->decimal('delivery_price', 10, 2)->default(0);
        });

        Schema::table('districts', function (Blueprint $table) {
            $table->dropColumn('delivery_price');
        });

        Schema::table('cities', function (Blueprint $table) {
            $table->dropColumn('delivery_price');
        });
    }
};
